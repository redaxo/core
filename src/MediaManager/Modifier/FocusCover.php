<?php

namespace Redaxo\Core\MediaManager\Modifier;

use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ModifierInterface;
use Redaxo\Core\MediaPool\FocusPoint;
use Redaxo\Core\MediaPool\Media;

/**
 * Crops an image to a fixed aspect ratio around its focus point and scales it down to the target size.
 *
 * Like `coverDown()` of Intervention Image, except that the cutout is not centered: it lies so that the focus point
 * is at the spot `placement` of the cutout (the center by default), as far as the image reaches. With the placement
 * 50,20 the point ends up in the upper fifth, e.g. when text covers the lower part. The image is never scaled up.
 *
 *     #[AsMediaType('teaser')]
 *     final class Teaser implements MediaType
 *     {
 *         public function process(MediaContext $context): void
 *         {
 *             $context->image->modify(FocusCover::forMedia($context->filename, 800, 450));
 *         }
 *     }
 */
final readonly class FocusCover implements ModifierInterface
{
    public function __construct(
        private int $width,
        private int $height,
        private FocusPoint $focus = new FocusPoint(),
        private FocusPoint $placement = new FocusPoint(),
    ) {}

    /**
     * With the focus point of a medium of the media pool. Without one the cutout is centered and the placement is
     * ignored: moving the center of the image to the upper edge would cut off its upper part.
     */
    public static function forMedia(Media|string $media, int $width, int $height, FocusPoint $placement = new FocusPoint()): self
    {
        $focus = ($media instanceof Media ? $media : Media::get($media))?->focusPoint;

        return null === $focus ? new self($width, $height) : new self($width, $height, $focus, $placement);
    }

    public function apply(ImageInterface $image): ImageInterface
    {
        $cutout = $this->cutout($image->width(), $image->height());
        if (null === $cutout) {
            return $image;
        }

        return $image->crop(...$cutout)->scaleDown($this->width, $this->height);
    }

    /**
     * Position of the focus point in the resulting image, for cropping it once more in the browser
     * (`object-position`): the cutout moves the point wherever it cannot lie at the placement.
     */
    public function focusInResult(int $sourceWidth, int $sourceHeight): FocusPoint
    {
        $cutout = $this->cutout($sourceWidth, $sourceHeight);
        if (null === $cutout) {
            return $this->focus;
        }
        [$width, $height, $x, $y] = $cutout;

        return new FocusPoint(
            ($this->focus->x / 100.0 * (float) $sourceWidth - (float) $x) / (float) $width * 100.0,
            ($this->focus->y / 100.0 * (float) $sourceHeight - (float) $y) / (float) $height * 100.0,
        );
    }

    /** @return array{int, int, int, int}|null width, height, left and top edge of the cutout */
    private function cutout(int $sourceWidth, int $sourceHeight): ?array
    {
        if ($sourceWidth < 1 || $sourceHeight < 1 || $this->width < 1 || $this->height < 1) {
            return null;
        }

        // the largest cutout in the target ratio
        $ratio = (float) $this->width / (float) $this->height;
        if ((float) $sourceWidth / (float) $sourceHeight > $ratio) {
            $height = $sourceHeight;
            $width = (int) round((float) $sourceHeight * $ratio);
        } else {
            $width = $sourceWidth;
            $height = (int) round((float) $sourceWidth / $ratio);
        }
        $width = max(1, min($width, $sourceWidth));
        $height = max(1, min($height, $sourceHeight));

        return [
            $width,
            $height,
            self::offset($this->focus->x, $width, $sourceWidth, $this->placement->x),
            self::offset($this->focus->y, $height, $sourceHeight, $this->placement->y),
        ];
    }

    /**
     * Left or top edge of the cutout: the focus (percent of the source) at the spot `placement` (percent of the
     * cutout), but inside the image.
     */
    private static function offset(float $focus, int $cutout, int $source, float $placement): int
    {
        $offset = $focus / 100.0 * (float) $source - (float) $cutout * $placement / 100.0;

        return (int) round(max(0.0, min($offset, (float) ($source - $cutout))));
    }
}
