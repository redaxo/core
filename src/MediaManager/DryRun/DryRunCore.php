<?php

namespace Redaxo\Core\MediaManager\DryRun;

use Intervention\Image\Interfaces\CoreInterface;
use Intervention\Image\Interfaces\FrameInterface;
use Intervention\Image\Interfaces\SizeInterface;
use Override;

/**
 * The core of an image without pixels: it only knows its size.
 *
 * @internal
 */
final class DryRunCore extends UnavailableCollection implements CoreInterface
{
    public function __construct(
        public SizeInterface $size,
    ) {}

    #[Override]
    public function native(): never
    {
        $this->unavailable();
    }

    #[Override]
    public function setNative(mixed $native): never
    {
        $this->unavailable();
    }

    #[Override]
    public function frame(int $position): never
    {
        $this->unavailable();
    }

    #[Override]
    public function add(FrameInterface $frame): never
    {
        $this->unavailable();
    }

    #[Override]
    public function loops(): never
    {
        $this->unavailable();
    }

    #[Override]
    public function setLoops(int $loops): CoreInterface
    {
        return $this;
    }

    #[Override]
    public function first(): never
    {
        $this->unavailable();
    }

    #[Override]
    public function last(): never
    {
        $this->unavailable();
    }

    #[Override]
    public function meta(): never
    {
        $this->unavailable();
    }
}
