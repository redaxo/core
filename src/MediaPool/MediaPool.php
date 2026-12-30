<?php

namespace Redaxo\Core\MediaPool;

use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleSliceReference;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Reference;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaUsageCheck;
use Redaxo\Core\MetaInfo\MetaUsage;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Str;
use Redaxo\Core\Util\UsageList;

use function count;
use function in_array;
use function strlen;

final class MediaPool
{
    /** Whether SVG files are sanitized while being added to the media pool. */
    public static bool $sanitizeSvgs = true;

    /**
     * Globally blocked file extensions (lowercase, without leading dot).
     *
     * A blocked extension must not appear as any dot-separated segment of a filename, see isAllowedExtension().
     * Extensions starting with `php` are always blocked, independently of this list.
     *
     * @var list<lowercase-string>
     */
    public static array $blockedExtensions = ['asp', 'aspx', 'bat', 'cfm', 'cgi', 'flv', 'hh', 'html', 'htaccess', 'htpasswd', 'ini', 'jsp', 'jsf', 'js', 'jsphp', 'log', 'mjs', 'pht', 'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phar', 'pl', 'ps1', 'phtml', 'py', 'rb', 'rm', 'sh', 'shmtl', 'shtml', 'swf', 'wasm', 'wmv', 'wma', 'xhtml', 'xht', 'xml'];

    /**
     * Mapping of file extensions (lowercase) to their allowed mime types, see isAllowedMimeType().
     *
     * The mapping acts as an additional allowlist on top of $blockedExtensions.
     * If empty, mime types are not checked at all.
     * The mime types must match the output of `File::mimeType()` and are compared case-sensitively.
     *
     * @var array<lowercase-string, list<lowercase-string>>
     */
    public static array $allowedMimeTypes = [
        // images
        'avif' => ['image/avif'],
        'eps' => ['application/postscript', 'image/x-eps'],
        'gif' => ['image/gif'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'jpg' => ['image/jpeg', 'image/pjpeg'],
        'png' => ['image/png'],
        'svg' => ['image/svg+xml'],
        'tif' => ['image/tiff'],
        'tiff' => ['image/tiff'],
        'webp' => ['image/webp'],

        // documents
        'doc' => ['application/msword', 'application/octet-stream', 'application/encrypted'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/octet-stream', 'application/encrypted'],
        'dot' => ['application/msword', 'application/octet-stream', 'application/encrypted'],
        'dotx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.template', 'application/octet-stream', 'application/encrypted'],
        'pdf' => ['application/pdf'],
        'pot' => ['application/vnd.ms-powerpoint'],
        'potx' => ['application/vnd.openxmlformats-officedocument.presentationml.template'],
        'pps' => ['application/vnd.ms-powerpoint'],
        'ppsx' => ['application/vnd.openxmlformats-officedocument.presentationml.slideshow'],
        'ppt' => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'rtf' => ['application/rtf'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream', 'application/encrypted'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/octet-stream', 'application/encrypted'],

        // text
        'csv' => ['text/csv', 'application/octet-stream'],
        'ics' => ['text/calendar'],
        'md' => ['text/markdown'],
        'srt' => ['text/plain'],
        'txt' => ['text/plain', 'application/octet-stream'],
        'vcf' => ['text/vcard'],
        'vtt' => ['text/vtt'],

        // archives
        'gz' => ['application/x-gzip'],
        'tar' => ['application/x-tar'],
        'zip' => ['application/x-zip-compressed', 'application/zip'],

        // audio/video
        'm4a' => ['audio/mp4', 'audio/x-m4a'],
        'm4v' => ['video/mp4', 'video/x-m4v'],
        'mov' => ['video/quicktime'],
        'movie' => ['video/quicktime'],
        'mp3' => ['audio/mpeg'],
        'mp4' => ['video/mp4'],
        'mpe' => ['video/mpeg'],
        'mpeg' => ['video/mpeg'],
        'mpg' => ['video/mpeg'],
        'oga' => ['audio/ogg', 'application/ogg'],
        'ogg' => ['audio/ogg', 'video/ogg', 'application/ogg'],
        'ogv' => ['video/ogg', 'application/ogg'],
        'wav' => ['audio/x-wav', 'audio/wav', 'audio/vnd.wave'],
        'weba' => ['audio/webm'],
        'webm' => ['video/webm'],
    ];

    /**
     * Erstellt einen Filename der eindeutig ist für den Medienpool.
     *
     * @psalm-taint-escape file
     * @psalm-taint-escape ssrf
     * @psalm-taint-escape url_path
     * @psalm-taint-escape url_component
     * @psalm-taint-specialize
     */
    public static function filename(string $mediaName, bool $doSubindexing = true): string
    {
        // ----- neuer filename und extension holen
        $newMediaName = Str::normalize(mb_scrub($mediaName, 'UTF-8'), '_', '.-@');

        $pos = strrpos($newMediaName, '.');
        if (false !== $pos) {
            $newMediaBaseName = substr($newMediaName, 0, strlen($newMediaName) - (strlen($newMediaName) - $pos));
            $newMediaExtension = substr($newMediaName, $pos, strlen($newMediaName) - $pos);
        } else {
            $newMediaBaseName = $newMediaName;
            $newMediaExtension = '';
        }

        // ---- ext checken - alle scriptendungen rausfiltern
        if (!self::isAllowedExtension($newMediaName)) {
            // make sure we dont add a 2nd file-extension to the file,
            // because some webspaces execute files like file.php.txt as a php script
            $newMediaBaseName .= str_replace('.', '_', $newMediaExtension);
            $newMediaExtension = '.txt';
        }

        // no base name left, e.g. because it consisted of non-latin characters only
        if ('' === $newMediaBaseName || str_starts_with($newMediaBaseName, '.')) {
            $newMediaBaseName = '_' . $newMediaBaseName;
        }

        $newMediaName = $newMediaBaseName . $newMediaExtension;

        if ($doSubindexing || $mediaName != $newMediaName) {
            // ----- datei schon vorhanden -> namen aendern -> _1 ..
            $cnt = 0;
            while (is_file(Path::media($newMediaName)) || Media::get($newMediaName)) {
                ++$cnt;
                $newMediaName = $newMediaBaseName . '_' . $cnt . $newMediaExtension;
            }
        }

        return $newMediaName;
    }

    /** Returns the places using the medium. */
    public static function findUsages(Media $media): UsageList
    {
        $usages = new UsageList();
        foreach (ArticleSliceReference::findArticles(Reference::media($media->fileName)) as ['articleId' => $articleId, 'languageId' => $languageId]) {
            $usages->add(I18n::rawMsg('usage_articles_content'), Article::get($articleId, $languageId)->name ?? (string) $articleId, Url::backendPage('content', ['article_id' => $articleId, 'mode' => 'edit', 'language' => $languageId]));
        }

        MetaUsage::addMediaUsages($usages, $media->fileName);

        Extension::dispatch(new MediaUsageCheck($media, $usages));

        return $usages;
    }

    /**
     * Check if the media type (extension) is allowed for upload.
     *
     * @param list<string> $types Restrict to these file extensions (in addition to the global block list)
     */
    public static function isAllowedExtension(string $filename, array $types = []): bool
    {
        $fileExt = mb_strtolower(File::extension($filename));

        if ('' === $filename || str_contains($fileExt, ' ') || '' === $fileExt) {
            return false;
        }

        if (str_starts_with($fileExt, 'php')) {
            return false;
        }

        // A blocked extension must not appear as a dot-separated segment anywhere in the filename,
        // to prevent double/multi extension vulnerabilities: some webspaces execute a file named
        // e.g. `foo.php.txt` or `foo.php.any.jpg` as php. Matching whole segments (instead of a
        // substring) avoids false positives like `foo.json` (contains `.js`) or `js_datei.txt`.
        foreach (explode('.', mb_strtolower($filename)) as $segment) {
            if (in_array($segment, self::$blockedExtensions, true)) {
                return false;
            }
        }

        $allowedExtensions = self::getAllowedExtensions($types);
        return !count($allowedExtensions) || in_array($fileExt, $allowedExtensions);
    }

    /**
     * Checks file against the optional allowlist in `self::$allowedMimeTypes`.
     *
     * @param string $path Path to the physical file
     * @param string|null $filename Optional filename, will be used for extracting the file extension.
     *                              If not given, the extension is extracted from `$path`.
     */
    public static function isAllowedMimeType(string $path, ?string $filename = null): bool
    {
        $allowedMimetypes = self::$allowedMimeTypes;

        if (!$allowedMimetypes) {
            return true;
        }

        $extension = mb_strtolower(File::extension($filename ?: $path));

        if (!isset($allowedMimetypes[$extension])) {
            return false;
        }

        $mimeType = File::mimeType($path, $filename);

        return in_array($mimeType, $allowedMimetypes[$extension]);
    }

    /**
     * Get allowed media type extensions given via media widget "types" param.
     *
     * @param list<string> $types
     * @return list<string> allowed extensions
     */
    public static function getAllowedExtensions(array $types = []): array
    {
        $allowedExtensions = [];
        foreach ($types as $ext) {
            $ext = ltrim($ext, '.');
            $ext = mb_strtolower($ext);
            if (!in_array($ext, self::$blockedExtensions)) { // allowedExtensions cannot override any blockedExtensions entry from master
                $allowedExtensions[] = $ext;
            }
        }
        return $allowedExtensions;
    }
}
