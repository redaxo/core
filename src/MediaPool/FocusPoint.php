<?php

namespace Redaxo\Core\MediaPool;

use Override;
use Redaxo\Core\MediaManager\Modifier\FocusCover;
use Stringable;

use function sprintf;

/**
 * The most important spot of an image, in percent of its width (x) and height (y): 0 is the left/top edge, 100 the
 * right/bottom one.
 *
 * Set in the media pool and available as {@see Media::$focusPoint}; media types crop around it with
 * {@see FocusCover}, images cropped by CSS use {@see self::cssPosition()}:
 *
 *     $media->focusPoint?->cssPosition();   // "52.3% 35.5%" for `object-position`
 */
final readonly class FocusPoint implements Stringable
{
    public float $x;
    public float $y;

    public function __construct(float $x = 50.0, float $y = 50.0)
    {
        $this->x = round(max(0.0, min(100.0, $x)), 1);
        $this->y = round(max(0.0, min(100.0, $y)), 1);
    }

    /** Reads the stored form `x,y`; null for an empty or invalid value. */
    public static function fromString(?string $value): ?self
    {
        if (null === $value || !preg_match('/^\s*(\d{1,3}(?:\.\d+)?)\s*,\s*(\d{1,3}(?:\.\d+)?)\s*$/', $value, $match)) {
            return null;
        }

        $x = (float) $match[1];
        $y = (float) $match[2];
        if ($x > 100 || $y > 100) {
            return null;
        }

        return new self($x, $y);
    }

    /** Value for the CSS properties `object-position` and `background-position`. */
    public function cssPosition(): string
    {
        return sprintf('%s%% %s%%', self::number($this->x), self::number($this->y));
    }

    /** The stored form `x,y` with one decimal place, e.g. `52.3,35.5`. */
    #[Override]
    public function __toString(): string
    {
        return self::number($this->x) . ',' . self::number($this->y);
    }

    private static function number(float $value): string
    {
        return number_format($value, 1, '.', '');
    }
}
