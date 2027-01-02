<?php

namespace Redaxo\Core\MediaManager;

use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Redaxo\Core\Addon\ExtensionPoint\AddonsBooted;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\Exception\RuntimeException;
use Redaxo\Core\ExtensionPoint\AsExtension;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\Filesystem\Dir;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Http\Session;
use Redaxo\Core\MediaManager\Exception\MediaNotFoundException;
use Redaxo\Core\MediaManager\ExtensionPoint\MediaManagerUrl;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaDeleted;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaUpdated;
use Redaxo\Core\MediaPool\Media;

use function array_filter;
use function array_values;
use function assert;
use function count;
use function filemtime;
use function glob;
use function hash;
use function is_dir;
use function is_file;
use function rtrim;
use function sprintf;
use function substr;

use const DIRECTORY_SEPARATOR;
use const GLOB_NOSORT;
use const GLOB_ONLYDIR;

/**
 * Front controller for delivering media files transformed by a {@see MediaType}.
 *
 * A media manager URL (`?rex_media_type=...&rex_media_file=...`) is handled in {@see self::init()}:
 * the registered type processes the file via {@see MediaProcessor}, the result is cached under a
 * content hash and delivered. Types are code-registered via
 * {@see AsMediaType}.
 */
final class MediaManager
{
    private static ?string $cacheDirectory = null;

    /** Set the base cache directory for generated files. */
    public static function setCacheDirectory(string $path): void
    {
        self::$cacheDirectory = rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
    }

    /** @internal */
    #[AsExtension(AddonsBooted::class, ExtensionLevel::Early)]
    public static function init(): void
    {
        $file = self::getMediaFile();
        $type = self::getMediaType();

        if ('' === $file || '' === $type || !MediaTypeRegistry::has($type)) {
            return;
        }

        self::handle($type, $file);
    }

    /** @internal */
    public static function getMediaFile(): string
    {
        return Path::basename(Request::get('rex_media_file', 'string'));
    }

    /** @internal */
    public static function getMediaType(): string
    {
        return Path::basename(Request::get('rex_media_type', 'string'));
    }

    /**
     * Builds the frontend URL that delivers the given file through the given media type.
     *
     * @param string $type Media type
     * @param string|Media $file Media file (a {@see Media} object provides its own change timestamp)
     * @param int|null $timestamp Last change timestamp of the file, used for the cache-buster
     *                            (not necessary when the file is given by a {@see Media} object)
     */
    public static function getUrl(string $type, Media|string $file, ?int $timestamp = null): string
    {
        if ($file instanceof Media) {
            if (null === $timestamp) {
                $timestamp = $file->updateDate;
            }

            $file = $file->fileName;
        }

        $params = [
            'rex_media_type' => $type,
            'rex_media_file' => $file,
        ];

        // cache-buster: changes whenever the media file or the type definition changes
        $sourceHash = MediaTypeRegistry::sourceHash($type);
        if ('' !== $sourceHash) {
            $params['buster'] = substr(hash('xxh128', $sourceHash . '|' . ($timestamp ?? 0)), 0, 12);
        }

        $url = Url::frontendController($params);

        return Extension::dispatch(new MediaManagerUrl($url, $type, $file, $params['buster'] ?? null));
    }

    /**
     * The given file as delivered through the given media type, to get the URL and the size of the result.
     *
     *     $image = MediaManager::get('teaser', $media);
     *     echo '<img src="' . escape($image->url) . '" width="' . $image->width . '" height="' . $image->height . '" alt="">';
     *
     * @param string $type Media type
     * @param string|Media $file Media file (a {@see Media} object provides its own change timestamp)
     * @param int|null $timestamp Last change timestamp of the file, see {@see self::getUrl()}
     */
    public static function get(string $type, Media|string $file, ?int $timestamp = null): ManagedMedia
    {
        if (!MediaTypeRegistry::has($type)) {
            throw new InvalidArgumentException(sprintf('The media type "%s" does not exist.', $type));
        }

        return new ManagedMedia($type, $file, $timestamp);
    }

    /**
     * Size of the resulting image, `null` if it is not an image or cannot be generated.
     *
     * @return array{width: int, height: int}|null
     *
     * @internal use {@see self::get()}
     */
    public static function getSize(string $typeName, string $file): ?array
    {
        $type = MediaTypeRegistry::get($typeName);
        assert(null !== $type);

        $file = Path::basename($file);
        $sourcePath = Path::media($file);

        // the size doesn't depend on the format, so every cached variant will do
        $formats = $type instanceof NegotiatesFormat ? [...$type->negotiableFormats(), null] : [null];
        foreach ($formats as $format) {
            $meta = self::cachedMeta(self::typeCacheFile($typeName, $file, $sourcePath, $format->name ?? ''));
            if (null !== $meta) {
                return $meta['size'];
            }
        }

        $manager = ImageManagerFactory::create();

        try {
            // generate the variant that most browsers will request anyway
            $format = $type instanceof NegotiatesFormat ? self::encodableFormats($type, $manager)[0] ?? null : null;
            $cacheFile = self::typeCacheFile($typeName, $file, $sourcePath, $format->name ?? '');

            return self::generate($type, $file, $cacheFile, $format, $manager)['size'];
        } catch (MediaNotFoundException) {
            return null;
        }
    }

    /**
     * Whether a raster preview can be generated for a file with the given extension on this system.
     *
     * Use this to decide between showing an actual thumbnail and falling back to a generic mime-type
     * icon: the answer depends on the available image driver and its delegates, so e.g. a PDF is
     * previewable on a server with Imagick + Ghostscript but not with the GD driver. SVG is *not*
     * covered here — it is displayed by the browser directly and needs no driver.
     *
     * Returns `false` when no image driver is available at all, so callers can rely on it without
     * guarding against a missing driver.
     */
    public static function canPreview(string $extension): bool
    {
        try {
            $manager = ImageManagerFactory::create();
        } catch (RuntimeException) {
            return false;
        }

        return ImageManagerFactory::canDecode($manager, $extension);
    }

    /**
     * Deletes cached files, optionally limited to a single media filename.
     *
     * @return int Number of deleted files
     */
    public static function deleteCache(?string $filename = null): int
    {
        $base = self::$cacheDirectory ?? Path::coreCache('media_manager/');

        // cache layout: {type}/{filename}/{hash} -- a media file's whole cache lives under
        // {type}/{filename}, so it can be dropped as a directory. The few {type} dirs are a fixed,
        // reused set, so they are left in place (they never accumulate per file).
        $counter = 0;
        foreach (glob($base . '*', GLOB_NOSORT | GLOB_ONLYDIR) ?: [] as $typeDir) {
            if (null === $filename) {
                $fileDirs = glob($typeDir . '/*', GLOB_NOSORT | GLOB_ONLYDIR) ?: [];
            } else {
                $fileDir = $typeDir . '/' . $filename;
                $fileDirs = is_dir($fileDir) ? [$fileDir] : [];
            }

            foreach ($fileDirs as $fileDir) {
                $counter += count(glob($fileDir . '/*', GLOB_NOSORT) ?: []);
                Dir::delete($fileDir);
            }
        }

        return $counter;
    }

    /** @internal */
    #[AsExtension]
    public static function mediaUpdated(MediaUpdated|MediaDeleted $ep): void
    {
        self::deleteCache($ep->media->fileName);
    }

    /** @return never */
    private static function handle(string $typeName, string $file): void
    {
        $type = MediaTypeRegistry::get($typeName);
        assert(null !== $type);

        // content negotiation (resolved before processing so cached variants need no re-processing)
        $negotiatedFormat = null;
        $manager = null;
        if ($type instanceof NegotiatesFormat) {
            // a negotiating type needs the manager even on a cache hit, to pick the right variant
            $manager = ImageManagerFactory::create();
            $accept = Request::server('HTTP_ACCEPT', 'string', '');
            $negotiatedFormat = FormatNegotiator::negotiate(self::encodableFormats($type, $manager), $accept);
        }

        $cacheFile = self::typeCacheFile($typeName, $file, Path::media($file), $negotiatedFormat->name ?? '');

        Response::cleanOutputBuffers();

        // prevent session locking through other addons
        Session::abort();

        $meta = self::cachedMeta($cacheFile);

        if (null === $meta) {
            try {
                $meta = self::generate($type, $file, $cacheFile, $negotiatedFormat, $manager ?? ImageManagerFactory::create());
            } catch (MediaNotFoundException) {
                header('HTTP/1.1 ' . Response::HTTP_NOT_FOUND);

                exit;
            }
        }

        self::sendFromCache($cacheFile, $meta);
    }

    /**
     * Candidates are limited to formats the driver can actually encode, so a missing AVIF/WebP encoder degrades
     * gracefully to the next format instead of producing an empty result.
     *
     * @return list<Format>
     */
    private static function encodableFormats(NegotiatesFormat $type, ImageManager $manager): array
    {
        return array_values(array_filter(
            $type->negotiableFormats(),
            static fn (Format $format): bool => ImageManagerFactory::canEncode($manager, $format),
        ));
    }

    /** @return array{mediaType: string, download: bool, downloadFilename: string, cacheControl: string|null, headers: array<string, string>, size: array{width: int, height: int}|null}|null */
    private static function cachedMeta(string $cacheFile): ?array
    {
        /** @var array{mediaType: string, download: bool, downloadFilename: string, cacheControl: string|null, headers: array<string, string>, size: array{width: int, height: int}|null}|null */
        return is_file($cacheFile) ? File::getCache($cacheFile . '.meta', null) : null;
    }

    /**
     * Processes the file and writes the result to the cache.
     *
     * @throws MediaNotFoundException
     * @return array{mediaType: string, download: bool, downloadFilename: string, cacheControl: string|null, headers: array<string, string>, size: array{width: int, height: int}|null}
     */
    private static function generate(MediaType $type, string $file, string $cacheFile, ?Format $format, ImageManager $manager): array
    {
        $result = new MediaProcessor($manager)->render($type, Path::media($file), $file, $format);

        if ($result->isRaw()) {
            assert(null !== $result->sourcePath);
            File::copy($result->sourcePath, $cacheFile);
        } else {
            assert(null !== $result->content);
            File::put($cacheFile, $result->content);
        }

        $meta = $result->meta();
        if ($type instanceof NegotiatesFormat) {
            // the response depends on the Accept header -> let browsers and CDNs cache per format
            $meta['headers']['Vary'] = 'Accept';
        }

        File::putCache($cacheFile . '.meta', $meta);

        return $meta;
    }

    /**
     * @param array{mediaType: string, download: bool, downloadFilename: string, cacheControl: string|null, headers: array<string, string>, size: array{width: int, height: int}|null} $meta
     * @return never
     */
    private static function sendFromCache(string $cacheFile, array $meta): void
    {
        // cache-buster present -> long-lived immutable caching (sent before any other cache-control)
        if (Request::get('buster')) {
            Response::sendCacheControl('public, max-age=31536000, immutable');
        } elseif (null !== $meta['cacheControl']) {
            Response::sendCacheControl($meta['cacheControl']);
        }

        foreach ($meta['headers'] as $name => $value) {
            Response::setHeader($name, $value);
        }

        Response::sendFile($cacheFile, $meta['mediaType'], $meta['download'] ? 'attachment' : 'inline', $meta['downloadFilename']);

        exit;
    }

    /**
     * Cache file path, laid out as `{type}/{filename}/{hash}` so a single media file's entire cache
     * (all variants and versions) lives under one directory and can be dropped wholesale.
     *
     * The hash embeds the type's source hash, the media's mtime and the variant (e.g. negotiated
     * format), so type edits and per-request variants invalidate/separate automatically.
     */
    private static function typeCacheFile(string $typeName, string $file, string $sourcePath, string $variant = ''): string
    {
        $base = self::$cacheDirectory ?? Path::coreCache('media_manager/');
        $mtime = is_file($sourcePath) ? (int) filemtime($sourcePath) : 0;
        $key = hash('xxh128', MediaTypeRegistry::sourceHash($typeName) . '|' . $mtime . '|' . $variant);

        return $base . $typeName . '/' . $file . '/' . $key;
    }
}
