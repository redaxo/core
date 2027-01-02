<?php

namespace Redaxo\Core\MediaManager\DryRun;

use Imagick;
use ImagickException;
use Intervention\Image\Drivers\AbstractDriver;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Drivers\Vips\Driver as VipsDriver;
use Intervention\Image\FileExtension;
use Intervention\Image\Format;
use Intervention\Image\Image;
use Intervention\Image\Interfaces\AnalyzerInterface;
use Intervention\Image\Interfaces\ColorInterface;
use Intervention\Image\Interfaces\ColorProcessorInterface;
use Intervention\Image\Interfaces\CoreInterface;
use Intervention\Image\Interfaces\DecoderInterface;
use Intervention\Image\Interfaces\DriverInterface;
use Intervention\Image\Interfaces\EncoderInterface;
use Intervention\Image\Interfaces\FontProcessorInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\ModifierInterface;
use Intervention\Image\Interfaces\SpecializableInterface;
use Intervention\Image\MediaType;
use Intervention\Image\Origin;
use Intervention\Image\Size;
use Jcupitt\Vips\Exception as VipsException;
use Jcupitt\Vips\Image as VipsImage;
use Override;
use Redaxo\Core\MediaManager\MediaType as MediaTypeInterface;
use Redaxo\Core\MediaPool\MediaHandler;

use function image_type_to_mime_type;
use function in_array;
use function is_file;
use function is_string;
use function ord;
use function sprintf;
use function str_contains;

use const IMAGETYPE_AVIF;
use const IMAGETYPE_BMP;
use const IMAGETYPE_GIF;
use const IMAGETYPE_JPEG;
use const IMAGETYPE_PNG;
use const IMAGETYPE_WEBP;

/**
 * Runs a {@see MediaTypeInterface} on images without pixels, to determine the size of the result without decoding,
 * transforming and encoding the source.
 *
 * Only what certainly leads to the same size as the real driver is supported, everything else is aborted with a
 * {@see DryRunUnsupportedException}.
 *
 * @internal
 */
final class DryRunDriver extends AbstractDriver
{
    private DriverInterface $realDriver;

    /**
     * @param DriverInterface $realDriver The driver whose result is predicted
     * @throws DryRunUnsupportedException if it is another driver than GD, Imagick or libvips, as others may e.g. round differently
     */
    public static function for(DriverInterface $realDriver): self
    {
        if (!$realDriver instanceof GdDriver && !$realDriver instanceof ImagickDriver && !$realDriver instanceof VipsDriver) {
            throw new DryRunUnsupportedException(sprintf('The driver "%s" is not supported.', $realDriver->id()));
        }

        $driver = new self($realDriver->config());
        $driver->realDriver = $realDriver;

        return $driver;
    }

    #[Override]
    public function id(): string
    {
        return 'dry-run';
    }

    #[Override]
    public function checkHealth(): void {}

    #[Override]
    public function version(): string
    {
        return $this->realDriver->version();
    }

    #[Override]
    public function supports(string|Format|FileExtension|MediaType $identifier): bool
    {
        return $this->realDriver->supports($identifier);
    }

    #[Override]
    public function createImage(int $width, int $height): ImageInterface
    {
        return new Image($this, new DryRunCore(new Size($width, $height)))->setExif(new UnavailableCollection());
    }

    #[Override]
    public function decodeImage(mixed $input, ?array $decoders = null): ImageInterface
    {
        if (!is_string($input) || str_contains($input, "\0") || !is_file($input)) {
            throw new DryRunUnsupportedException('Only files are supported as source.');
        }

        $info = @getimagesize($input);
        if (!$info) {
            throw new DryRunUnsupportedException('The size of the source is unknown.');
        }
        [$width, $height, $type] = $info;

        if ($width < 1 || $height < 1 || !$this->isPredictable($input, $type)) {
            throw new DryRunUnsupportedException('The size after decoding the source is not predictable.');
        }

        if ($this->config()->autoOrientation) {
            [$width, $height] = $this->orientedSize($input, $type, $width, $height);
        }

        return $this->createImage($width, $height)->setOrigin(new Origin(image_type_to_mime_type($type), $input));
    }

    #[Override]
    public function decodeColor(mixed $input, ?array $decoders = null): ColorInterface
    {
        return $this->realDriver->decodeColor($input, $decoders);
    }

    /** @psalm-suppress InvalidReturnType */
    #[Override]
    public function specializeModifier(ModifierInterface $modifier): ModifierInterface
    {
        // modifiers that are not driver-specific are composed of others
        /** @psalm-suppress InvalidReturnStatement */
        return $modifier instanceof SpecializableInterface ? new DryRunModifier($modifier) : $modifier; // @phpstan-ignore return.type (the real drivers return other classes as well)
    }

    /** @psalm-suppress InvalidReturnType */
    #[Override]
    public function specializeAnalyzer(AnalyzerInterface $analyzer): AnalyzerInterface
    {
        /** @psalm-suppress InvalidReturnStatement */
        return $analyzer instanceof SpecializableInterface ? new DryRunSizeAnalyzer($analyzer) : $analyzer; // @phpstan-ignore return.type (the real drivers return other classes as well)
    }

    #[Override]
    public function specializeEncoder(EncoderInterface $encoder): EncoderInterface
    {
        throw new DryRunUnsupportedException('Images without pixels cannot be encoded.');
    }

    #[Override]
    public function specializeDecoder(DecoderInterface $decoder): DecoderInterface
    {
        throw new DryRunUnsupportedException('Decoders are not supported.');
    }

    #[Override]
    public function createCore(array $frames): CoreInterface
    {
        throw new DryRunUnsupportedException('Frames are not supported.');
    }

    #[Override]
    public function colorProcessor(ImageInterface $image): ColorProcessorInterface
    {
        throw new DryRunUnsupportedException('Colors are not supported.');
    }

    #[Override]
    public function fontProcessor(): FontProcessorInterface
    {
        throw new DryRunUnsupportedException('Fonts are not supported.');
    }

    /** Whether the header of the file reveals the size after decoding. */
    private function isPredictable(string $path, int $type): bool
    {
        if (IMAGETYPE_WEBP === $type && !$this->realDriver instanceof VipsDriver) {
            // Imagick applies the EXIF orientation of a WebP, but doesn't report it: byte 20 of the extended format
            // contains the flag for the existence of EXIF data
            $header = (string) @file_get_contents($path, length: 21);

            return 'VP8X' !== substr($header, 12, 4) || 0 === (ord($header[20] ?? "\xff") & 0x08);
        }

        if (IMAGETYPE_AVIF === $type) {
            // the rotation is part of the image itself and only libvips reveals the size after applying it
            return $this->realDriver instanceof VipsDriver && $this->config()->autoOrientation;
        }

        return in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, IMAGETYPE_BMP], true);
    }

    /**
     * Size with the EXIF orientation applied in the same way as by the real driver.
     *
     * @return array{int, int}
     */
    private function orientedSize(string $path, int $type, int $width, int $height): array
    {
        // the orientations 5 to 8 include a rotation by 90 degrees
        if ($this->realDriver instanceof ImagickDriver) {
            try {
                $imagick = new Imagick();
                $imagick->pingImage($path);
            } catch (ImagickException $e) {
                throw new DryRunUnsupportedException('The source cannot be read.', previous: $e);
            }

            return in_array($imagick->getImageOrientation(), [5, 6, 7, 8], true) ? [$height, $width] : [$width, $height];
        }

        if ($this->realDriver instanceof VipsDriver) {
            try {
                // only reads the header; libvips caches by path, `revalidate` detects replaced files
                $vips = VipsImage::newFromFile($path, ['revalidate' => true]);
                $rotated = in_array('orientation', $vips->getFields(), true) && in_array($vips->get('orientation'), [5, 6, 7, 8], true);
            } catch (VipsException $e) {
                throw new DryRunUnsupportedException('The source cannot be read.', previous: $e);
            }

            return $rotated ? [$vips->height, $vips->width] : [$vips->width, $vips->height];
        }

        // GD ignores the orientation of other formats
        $size = IMAGETYPE_JPEG === $type ? MediaHandler::imageSize($path) : null;

        return $size ? [$size['width'], $size['height']] : [$width, $height];
    }
}
