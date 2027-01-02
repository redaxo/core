<?php

namespace Redaxo\Core\MediaManager;

/**
 * The outcome of processing a media type: either freshly encoded image bytes or a raw file to be
 * streamed as-is (for media a type chose not to decode as an image).
 *
 * @psalm-type TMeta = array{mediaType: string, download: bool, downloadFilename: string, cacheControl: string|null, headers: array<string, string>, size: array{width: int, height: int}|null}
 *
 * @internal
 */
final readonly class MediaResult
{
    /**
     * @param string|null $content Encoded image bytes, or `null` for a raw file
     * @param string|null $sourcePath Path of the raw file to stream, or `null` for encoded content
     * @param string $mediaType Content type of the result
     * @param array{width: int, height: int}|null $size Size of the image, `null` if the result is not an image
     */
    private function __construct(
        public ?string $content,
        public ?string $sourcePath,
        public string $mediaType,
        public MediaResponse $response,
        public ?array $size,
    ) {}

    /** @param array{width: int, height: int} $size */
    public static function image(string $content, string $mediaType, MediaResponse $response, array $size): self
    {
        return new self($content, null, $mediaType, $response, $size);
    }

    /** @param array{width: int, height: int}|null $size */
    public static function raw(string $sourcePath, string $mediaType, MediaResponse $response, ?array $size): self
    {
        return new self(null, $sourcePath, $mediaType, $response, $size);
    }

    public function isRaw(): bool
    {
        return null !== $this->sourcePath;
    }

    /**
     * Serializable delivery metadata, persisted alongside the cache file so a cache hit can send
     * the same headers without re-running the type.
     *
     * @return TMeta
     */
    public function meta(): array
    {
        return [
            'mediaType' => $this->mediaType,
            'download' => $this->response->download,
            'downloadFilename' => $this->response->downloadFilename,
            'cacheControl' => $this->response->cacheControl,
            'headers' => $this->response->headers,
            'size' => $this->size,
        ];
    }
}
