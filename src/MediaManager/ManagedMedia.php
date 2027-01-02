<?php

namespace Redaxo\Core\MediaManager;

use Redaxo\Core\MediaPool\Media;

/**
 * A media file as delivered through a {@see MediaType}, see {@see MediaManager::get()}.
 *
 * Everything is determined on first access, so e.g. using only the URL never processes the file.
 */
final class ManagedMedia
{
    /** URL that delivers the file through the media type. */
    public private(set) string $url {
        get => $this->url ??= MediaManager::getUrl($this->type, $this->file, $this->timestamp);
    }

    /**
     * Width of the resulting image; `null` if the result isn't an image or cannot be generated, e.g. because the source
     * file does not exist.
     *
     * For most images the size is calculated without generating them. If that isn't possible (e.g. for PDF sources, AVIF
     * sources with GD or Imagick, or types using the image content like `trim()`), the image is generated and cached on
     * first access.
     */
    public ?int $width {
        get => $this->size['width'] ?? null;
    }

    /** Height of the resulting image, see {@see self::$width}. */
    public ?int $height {
        get => $this->size['height'] ?? null;
    }

    /** @var array{width: int, height: int}|false|null `false` if there is no size, `null` until it is determined */
    private array|false|null $size = null {
        get => $this->size ??= MediaManager::getSize($this->type, $this->file instanceof Media ? $this->file->fileName : $this->file) ?? false;
    }

    /** @internal use {@see MediaManager::get()} */
    public function __construct(
        public readonly string $type,
        private readonly Media|string $file,
        private readonly ?int $timestamp = null,
    ) {}
}
