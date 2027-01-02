<?php

namespace Redaxo\Core\MediaManager\DryRun;

use Intervention\Image\Interfaces\CollectionInterface;
use IteratorAggregate;
use Override;
use Traversable;

/**
 * Stands in for image data that does not exist in a dry run: every access aborts the dry run, instead of pretending
 * that the image had e.g. no frames or no EXIF data.
 *
 * @implements IteratorAggregate<never, never>
 *
 * @internal
 */
class UnavailableCollection implements CollectionInterface, IteratorAggregate
{
    #[Override]
    public function getIterator(): Traversable
    {
        $this->unavailable();
    }

    #[Override]
    public function has(int|string $key): bool
    {
        $this->unavailable();
    }

    #[Override]
    public function push(mixed $item): CollectionInterface
    {
        $this->unavailable();
    }

    #[Override]
    public function get(int|string $key, mixed $default = null): mixed
    {
        $this->unavailable();
    }

    #[Override]
    public function set(int|string $key, mixed $item): CollectionInterface
    {
        $this->unavailable();
    }

    #[Override]
    public function at(int $key = 0, mixed $default = null): mixed
    {
        $this->unavailable();
    }

    #[Override]
    public function first(): mixed
    {
        $this->unavailable();
    }

    #[Override]
    public function last(): mixed
    {
        $this->unavailable();
    }

    #[Override]
    public function count(): int
    {
        $this->unavailable();
    }

    #[Override]
    public function map(callable $callback): CollectionInterface
    {
        $this->unavailable();
    }

    #[Override]
    public function filter(callable $callback): CollectionInterface
    {
        $this->unavailable();
    }

    #[Override]
    public function clear(): CollectionInterface
    {
        $this->unavailable();
    }

    #[Override]
    public function toArray(): array
    {
        $this->unavailable();
    }

    #[Override]
    public function slice(int $offset, ?int $length = null): CollectionInterface
    {
        $this->unavailable();
    }

    protected function unavailable(): never
    {
        throw new DryRunUnsupportedException('The image data is not available in a dry run.');
    }
}
