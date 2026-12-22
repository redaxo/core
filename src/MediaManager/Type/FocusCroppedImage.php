<?php

namespace Redaxo\Core\MediaManager\Type;

use Redaxo\Core\MediaManager\MediaContext;
use Redaxo\Core\MediaManager\MediaType;
use Redaxo\Core\MediaManager\Modifier\FocusCover;
use Redaxo\Core\MediaPool\FocusPoint;
use Redaxo\Core\MediaPool\Media;

/**
 * Base class for media types with a fixed aspect ratio which crop around the focus point ({@see FocusCover}).
 * A project sets the names and sizes with `#[AsMediaType]` at its own subclass:
 *
 *     #[AsMediaType('teaser', width: 800, height: 450)]
 *     #[AsMediaType('hero_mobile', width: 800, height: 1000, placeY: 20)]
 *     final readonly class CroppedImages extends FocusCroppedImage implements NegotiatesFormat
 *     {
 *         use NegotiatesImageFormats;
 *     }
 *
 * `placeX`/`placeY` set where in the cutout the focus point should lie (percent, the center by default).
 */
abstract readonly class FocusCroppedImage implements MediaType
{
    public function __construct(
        public int $width,
        public int $height,
        public float $placeX = 50.0,
        public float $placeY = 50.0,
    ) {}

    public function process(MediaContext $context): void
    {
        $context->image->modify(FocusCover::forMedia($context->filename, $this->width, $this->height, new FocusPoint($this->placeX, $this->placeY)));
    }

    /**
     * Position of the focus point in the delivered image, for cropping it once more in the browser
     * (`object-position`); null without a focus point or without known image size.
     */
    public function focusInResult(Media $media): ?FocusPoint
    {
        if (null === $media->focusPoint || !$media->width || !$media->height) {
            return null;
        }

        return new FocusCover($this->width, $this->height, $media->focusPoint, new FocusPoint($this->placeX, $this->placeY))
            ->focusInResult($media->width, $media->height);
    }
}
