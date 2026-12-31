<?php

namespace Redaxo\Core\MediaManager;

use finfo;
use Imagick;
use ImagickException;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ImageManagerInterface;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\MediaManager\Exception\MediaNotFoundException;

use function class_exists;
use function getimagesize;
use function getimagesizefromstring;
use function is_array;
use function is_file;
use function str_contains;
use function strlen;
use function strtolower;

use const FILEINFO_MIME_TYPE;

/**
 * The single touch point a {@see MediaType} works with.
 *
 * It carries metadata about the source file, lazy access to the decoded Intervention image and the
 * {@see MediaResponse} describing how the result is delivered.
 *
 * The image is decoded lazily on first access to `$image`: a type that only manipulates the
 * response (e.g. forcing a download of a non-image file like a PDF) never triggers decoding, and
 * the engine streams the raw source file. A type may also supply its own source — a different file
 * (e.g. from a non-public directory) by assigning {@see self::$sourcePath}, or arbitrary content (a
 * file path or binary string, e.g. a database BLOB) via {@see self::decode()}, or assign an image
 * directly to {@see self::$image}.
 *
 * The image is mutated in place via the Intervention API (`$context->image->scaleDown(...)` etc.).
 */
final class MediaContext
{
    /**
     * Path to the source file. Assigning a new path switches the source (e.g. to a file outside the
     * media pool) and discards any image decoded so far.
     */
    public string $sourcePath {
        set(string $path) {
            $this->sourcePath = $path;
            $this->decodedImage = null;
        }
    }

    /** Format (file extension) of the current source, derived from {@see self::$sourcePath}. */
    public string $sourceFormat {
        get => strtolower(File::extension($this->sourcePath));
    }

    /** The working image. Decoded lazily from the current source on first read; assignable directly. */
    public ImageInterface $image {
        /** @throws MediaNotFoundException if the source cannot be decoded as an image */
        get => $this->decodedImage ??= $this->load($this->sourcePath);
        set {
            $this->decodedImage = $value;
        }
    }

    /** Backing store for {@see self::$image}; kept separate so {@see self::isImageDecoded()} can be queried without triggering decoding. */
    private ?ImageInterface $decodedImage = null;

    public readonly MediaResponse $response;

    /**
     * @param string $filename Original media filename (basename), e.g. `image.jpg`
     * @param string $sourcePath Path to the source file
     *
     * @internal the engine builds the context; a {@see MediaType} only receives it
     */
    public function __construct(
        public readonly string $filename,
        string $sourcePath,
        private readonly ImageManagerInterface $manager,
    ) {
        $this->sourcePath = $sourcePath;
        $this->response = new MediaResponse($filename);
    }

    /**
     * Decode an arbitrary source — a file path or a binary string (e.g. a database BLOB) — and use
     * it as the working image.
     *
     * @throws MediaNotFoundException if the source cannot be decoded as an image
     */
    public function decode(string $source): ImageInterface
    {
        return $this->decodedImage = $this->load($source);
    }

    /** @throws MediaNotFoundException if the source cannot be decoded as an image */
    private function load(string $source): ImageInterface
    {
        $this->assertDecodable($source);

        $firstPage = $this->readFirstPageOfDelegateFormat($source);
        if (null !== $firstPage) {
            try {
                return $this->manager->decode($firstPage);
            } catch (ImageException) {
                // another driver than Imagick is configured, it decodes the file itself
            }
        }

        try {
            return $this->manager->decode($source);
        } catch (ImageException $e) {
            throw new MediaNotFoundException('Could not decode media source as an image.', $e);
        }
    }

    /**
     * Reads only the first page of a file in a delegate format (PDF, TIFF, PSD) with Imagick.
     *
     * Imagick otherwise renders every page of a PDF (and every page or layer of a TIFF or PSD), although a media type only needs
     * the first one. And `getimagesize()` cannot read these formats, so their size is checked here, before rendering.
     *
     * @throws MediaNotFoundException if the first page exceeds the maximum image size or cannot be read
     */
    private function readFirstPageOfDelegateFormat(string $source): ?Imagick
    {
        if (!class_exists(Imagick::class) || str_contains($source, "\0") || !is_file($source)) {
            return null;
        }
        if (!isset(ImageManagerFactory::$delegateFormats[strtolower(File::extension($source))])) {
            return null;
        }

        try {
            $ping = new Imagick();
            $ping->pingImage($source . '[0]');
            if ($ping->getImageWidth() * $ping->getImageHeight() > ImageManagerFactory::$maxPixels) {
                throw new MediaNotFoundException('Media source exceeds the maximum image size.');
            }
            $ping->clear();

            $imagick = new Imagick();
            $imagick->readImage($source . '[0]');

            return $imagick;
        } catch (ImagickException $e) {
            throw new MediaNotFoundException('Could not decode media source as an image.', $e);
        }
    }

    /** @throws MediaNotFoundException if the source is not an allowed image format or too large */
    private function assertDecodable(string $source): void
    {
        $isPath = !str_contains($source, "\0") && strlen($source) < 4096 && is_file($source);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($isPath ? $finfo->file($source) : $finfo->buffer($source));

        if (!ImageManagerFactory::isDecodable($mime, $isPath ? File::extension($source) : null)) {
            throw new MediaNotFoundException('Media source is not a decodable image format.');
        }

        $size = $isPath ? @getimagesize($source) : @getimagesizefromstring($source);
        if (is_array($size) && $size[0] * $size[1] > ImageManagerFactory::$maxPixels) {
            throw new MediaNotFoundException('Media source exceeds the maximum image size.');
        }
    }

    /** Whether the media was decoded as an image (i.e. `$image` was accessed or assigned). */
    public function isImageDecoded(): bool
    {
        return null !== $this->decodedImage;
    }
}
