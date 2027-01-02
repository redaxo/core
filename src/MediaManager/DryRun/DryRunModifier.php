<?php

namespace Redaxo\Core\MediaManager\DryRun;

use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ModifierInterface;
use Intervention\Image\Interfaces\SizeInterface;
use Intervention\Image\Modifiers;
use Intervention\Image\Size;
use Override;

use function fmod;
use function sprintf;

/**
 * Applies only the effect of a modifier on the size of the image.
 *
 * @internal
 */
final readonly class DryRunModifier implements ModifierInterface
{
    public function __construct(
        private ModifierInterface $modifier,
    ) {}

    #[Override]
    public function apply(ImageInterface $image): ImageInterface
    {
        $core = $image->core();
        if (!$core instanceof DryRunCore) {
            throw new DryRunUnsupportedException('The image was not created by the dry run.');
        }

        $core->size = $this->resultingSize($core->size);

        return $image;
    }

    private function resultingSize(SizeInterface $size): SizeInterface
    {
        $modifier = $this->modifier;

        // compared by the exact class, a subclass may behave differently
        switch ($modifier::class) {
            case Modifiers\ResizeModifier::class:
                return $size->resize($modifier->width, $modifier->height);
            case Modifiers\ResizeDownModifier::class:
                return $size->resizeDown($modifier->width, $modifier->height);
            case Modifiers\ScaleModifier::class:
                return $size->scale($modifier->width, $modifier->height);
            case Modifiers\ScaleDownModifier::class:
                return $size->scaleDown($modifier->width, $modifier->height);

            case Modifiers\CoverDownModifier::class:
                return new Size($modifier->width, $modifier->height)
                    ->contain($size->width(), $size->height())
                    ->resizeDown($modifier->width, $modifier->height);

            case Modifiers\CoverModifier::class:
            case Modifiers\ContainModifier::class:
            case Modifiers\ContainDownModifier::class:
            case Modifiers\CropModifier::class:
                return new Size($modifier->width, $modifier->height);

            case Modifiers\ResizeCanvasModifier::class:
                return new Size($modifier->width ?? $size->width(), $modifier->height ?? $size->height());
            case Modifiers\ResizeCanvasRelativeModifier::class:
                return new Size($size->width() + ($modifier->width ?? 0), $size->height() + ($modifier->height ?? 0));

            case Modifiers\RotateModifier::class:
                // for other angles the size depends on the rounding of the driver
                return match (fmod($modifier->angle, 180)) {
                    0.0 => $size,
                    90.0, -90.0 => new Size($size->height(), $size->width()),
                    default => throw new DryRunUnsupportedException('Only rotations by multiples of 90 degrees are supported.'),
                };

            case Modifiers\BlurModifier::class:
            case Modifiers\BrightnessModifier::class:
            case Modifiers\ColorizeModifier::class:
            case Modifiers\ColorspaceModifier::class:
            case Modifiers\ContrastModifier::class:
            case Modifiers\DrawBezierModifier::class:
            case Modifiers\DrawEllipseModifier::class:
            case Modifiers\DrawLineModifier::class:
            case Modifiers\DrawPixelModifier::class:
            case Modifiers\DrawPolygonModifier::class:
            case Modifiers\DrawRectangleModifier::class:
            case Modifiers\FillModifier::class:
            case Modifiers\FillTransparentAreasModifier::class:
            case Modifiers\FlipModifier::class:
            case Modifiers\GammaModifier::class:
            case Modifiers\GrayscaleModifier::class:
            case Modifiers\InsertModifier::class:
            case Modifiers\InvertModifier::class:
            case Modifiers\OrientModifier::class: // already applied to the initial size
            case Modifiers\PixelateModifier::class:
            case Modifiers\ProfileModifier::class:
            case Modifiers\ReduceColorsModifier::class:
            case Modifiers\RemoveAnimationModifier::class:
            case Modifiers\RemoveProfileModifier::class:
            case Modifiers\ResolutionModifier::class:
            case Modifiers\SharpenModifier::class:
            case Modifiers\SliceAnimationModifier::class:
            case Modifiers\TextModifier::class:
                return $size;
        }

        throw new DryRunUnsupportedException(sprintf('The effect of "%s" on the size is unknown.', $modifier::class));
    }
}
