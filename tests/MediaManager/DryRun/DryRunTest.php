<?php

namespace Redaxo\Core\Tests\MediaManager\DryRun;

use Closure;
use Imagick;
use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Drivers\Vips\Driver as VipsDriver;
use Intervention\Image\Exceptions\MissingDependencyException;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\DriverInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Filesystem\Dir;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\MediaManager\DryRun\DryRunDriver;
use Redaxo\Core\MediaManager\DryRun\DryRunUnsupportedException;
use Redaxo\Core\MediaManager\MediaContext;
use Redaxo\Core\MediaManager\MediaProcessor;
use Redaxo\Core\MediaManager\MediaType;
use Redaxo\Core\MediaManager\Modifier\FocusCover;
use Redaxo\Core\MediaPool\FocusPoint;

use function extension_loaded;
use function strlen;

/** @internal */
final class DryRunTest extends TestCase
{
    private const array DRIVERS = ['gd' => GdDriver::class, 'imagick' => ImagickDriver::class, 'vips' => VipsDriver::class];

    private string $dir;

    #[Override]
    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rex-mm-dry-run-' . uniqid();
        Dir::create($this->dir);
    }

    #[Override]
    protected function tearDown(): void
    {
        Dir::delete($this->dir);
    }

    /** @param Closure(ImageInterface): mixed $process */
    #[DataProvider('providePredictsSizeOfRealResult')]
    public function testPredictsSizeOfRealResult(Closure $process): void
    {
        $type = self::type($process);

        foreach (self::managers() as $driver => $manager) {
            foreach ([[61, 40], [40, 61], [300, 199], [1, 7]] as [$width, $height]) {
                foreach ([1, 3, 6] as $orientation) {
                    // libvips caches by path
                    $source = $this->dir . "/{$width}x{$height}-$orientation.jpg";
                    File::put($source, self::jpeg($width, $height, $orientation));

                    $processor = new MediaProcessor($manager);
                    self::assertSame(
                        $processor->render($type, $source, 'source.jpg')->size,
                        $processor->predictSize($type, $source, 'source.jpg'),
                        "$driver, {$width}x{$height}, orientation $orientation",
                    );
                }
            }
        }
    }

    /** @return iterable<string, array{Closure(ImageInterface): mixed}> */
    public static function providePredictsSizeOfRealResult(): iterable
    {
        yield 'untouched' => [static fn (ImageInterface $image) => $image->width()];
        yield 'resize' => [static fn (ImageInterface $image) => $image->resize(50, 20)];
        yield 'resize width only' => [static fn (ImageInterface $image) => $image->resize(50)];
        yield 'resizeDown' => [static fn (ImageInterface $image) => $image->resizeDown(50, 50)];
        yield 'scale' => [static fn (ImageInterface $image) => $image->scale(77, 77)];
        yield 'scale height only' => [static fn (ImageInterface $image) => $image->scale(height: 33)];
        yield 'scaleDown' => [static fn (ImageInterface $image) => $image->scaleDown(50, 50)];
        yield 'cover' => [static fn (ImageInterface $image) => $image->cover(50, 30)];
        yield 'coverDown' => [static fn (ImageInterface $image) => $image->coverDown(50, 50)];
        yield 'coverDown partly larger' => [static fn (ImageInterface $image) => $image->coverDown(200, 30)];
        yield 'contain' => [static fn (ImageInterface $image) => $image->contain(50, 30)];
        yield 'containDown' => [static fn (ImageInterface $image) => $image->containDown(200, 100)];
        yield 'crop' => [static fn (ImageInterface $image) => $image->crop(30, 20)];
        yield 'crop larger than image' => [static fn (ImageInterface $image) => $image->crop(400, 20, alignment: Alignment::CENTER)];
        yield 'resizeCanvas' => [static fn (ImageInterface $image) => $image->resizeCanvas(70)];
        yield 'resizeCanvasRelative' => [static fn (ImageInterface $image) => $image->resizeCanvasRelative(10, 4)];
        yield 'rotate 90' => [static fn (ImageInterface $image) => $image->rotate(90)];
        yield 'rotate -90' => [static fn (ImageInterface $image) => $image->rotate(-90)];
        yield 'rotate 180' => [static fn (ImageInterface $image) => $image->rotate(180)];
        yield 'rotate 270' => [static fn (ImageInterface $image) => $image->rotate(270)];
        yield 'focus cover' => [static fn (ImageInterface $image) => $image->modify(new FocusCover(50, 30, new FocusPoint(10, 90)))];
        yield 'effects' => [static fn (ImageInterface $image) => $image->grayscale()->blur(1)->sharpen(5)->flip()->invert()->brightness(5)->contrast(5)->gamma(1.2)->colorize(5)->pixelate(2)->orient()];
        yield 'chain' => [static fn (ImageInterface $image) => $image->rotate(90)->scaleDown(45)->resizeCanvasRelative(3, 3)->cover(31, 17)->scale(height: 50)];
        yield 'depending on size' => [static fn (ImageInterface $image) => $image->width() > $image->height() ? $image->scale(50) : $image->cover(20, 20)];
        yield 'clone' => [static function (ImageInterface $image): void {
            (clone $image)->scale(5);
            $image->scale(20);
        }];
    }

    /** @param Closure(ImageInterface): mixed $process */
    #[DataProvider('provideRejectsUnpredictableTypes')]
    public function testRejectsUnpredictableTypes(Closure $process): void
    {
        $source = $this->dir . '/source.jpg';
        File::put($source, self::jpeg(30, 20, 1));

        foreach (self::managers() as $manager) {
            try {
                new MediaProcessor($manager)->predictSize(self::type($process), $source, 'source.jpg');
                self::fail('Expected a DryRunUnsupportedException');
            } catch (DryRunUnsupportedException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** @return iterable<string, array{Closure(ImageInterface): mixed}> */
    public static function provideRejectsUnpredictableTypes(): iterable
    {
        yield 'trim' => [static fn (ImageInterface $image) => $image->trim()];
        yield 'rotate by other angles' => [static fn (ImageInterface $image) => $image->rotate(45)];
        yield 'color' => [static fn (ImageInterface $image) => $image->colorAt(0, 0)];
        yield 'native image' => [static fn (ImageInterface $image) => $image->core()->native()];
        yield 'frames' => [static function (ImageInterface $image): void {
            foreach ($image as $_) {
            }
        }];
        yield 'animation' => [static fn (ImageInterface $image) => $image->isAnimated()];
        yield 'exif' => [static fn (ImageInterface $image) => $image->exif('IFD0.Model')];
        yield 'encode' => [static fn (ImageInterface $image) => $image->encodeUsingFormat(Format::PNG)];
        yield 'invalid size' => [static fn (ImageInterface $image) => $image->scale(-5)];
    }

    public function testRejectsOtherDrivers(): void
    {
        $driver = self::createStub(DriverInterface::class);
        $driver->method('id')->willReturn('other');

        $this->expectException(DryRunUnsupportedException::class);

        DryRunDriver::for($driver);
    }

    public function testSourceFormats(): void
    {
        $type = self::type(static fn (ImageInterface $image) => $image->scale(30));

        $managers = self::managers();
        $encoder = array_values($managers)[0];

        foreach ([Format::PNG, Format::GIF, Format::WEBP, Format::BMP, Format::AVIF] as $format) {
            $source = $this->dir . '/source.' . $format->fileExtension()->value;
            File::put($source, (string) $encoder->createImage(60, 40)->encodeUsingFormat($format));

            foreach ($managers as $driver => $manager) {
                try {
                    $size = new MediaProcessor($manager)->predictSize($type, $source, 'source');
                } catch (DryRunUnsupportedException) {
                    // not every libvips build can read BMP
                    self::assertContains($format, 'vips' === $driver ? [Format::AVIF, Format::BMP] : [Format::AVIF]);
                    continue;
                }

                self::assertSame(['width' => 30, 'height' => 20], $size, $driver . ' ' . $format->name);
            }
        }
    }

    /** The drivers treat the orientation of these formats differently, a wrong prediction is the only thing not allowed. */
    public function testOrientationOfOtherFormats(): void
    {
        if (!extension_loaded('imagick')) {
            self::markTestSkipped('The imagick extension is required.');
        }

        $type = self::type(static fn (ImageInterface $image) => $image->scale(30));

        foreach (['png', 'webp'] as $extension) {
            $source = $this->dir . '/source.' . $extension;
            $imagick = new Imagick();
            $imagick->newImage(60, 40, 'red');
            $imagick->setImageFormat($extension);
            $imagick->profileImage('exif', self::exif(6));
            $imagick->setImageOrientation(6);
            $imagick->writeImage($source);

            foreach (self::managers() as $driver => $manager) {
                $processor = new MediaProcessor($manager);
                try {
                    $size = $processor->predictSize($type, $source, 'source.' . $extension);
                } catch (DryRunUnsupportedException) {
                    $this->addToAssertionCount(1);
                    continue;
                }

                self::assertSame($processor->render($type, $source, 'source.' . $extension)->size, $size, "$driver, $extension");
            }
        }
    }

    public function testRawImage(): void
    {
        $source = $this->dir . '/source.jpg';
        File::put($source, self::jpeg(30, 20, 1));
        $type = new class implements MediaType {
            #[Override]
            public function process(MediaContext $context): void {}
        };

        foreach (self::managers() as $manager) {
            $processor = new MediaProcessor($manager);
            self::assertSame(['width' => 30, 'height' => 20], $processor->predictSize($type, $source, 'source.jpg'));
            self::assertSame(['width' => 30, 'height' => 20], $processor->render($type, $source, 'source.jpg')->size);
        }
    }

    /** @return array<string, ImageManager> */
    private static function managers(): array
    {
        $managers = [];
        foreach (self::DRIVERS as $name => $driver) {
            try {
                $driver = new $driver();
                $driver->checkHealth();
            } catch (MissingDependencyException) {
                continue;
            }

            $managers[$name] = new ImageManager($driver);
        }

        return $managers;
    }

    /** @param Closure(ImageInterface): mixed $process */
    private static function type(Closure $process): MediaType
    {
        return new class($process) implements MediaType {
            /** @param Closure(ImageInterface): mixed $process */
            public function __construct(
                private readonly Closure $process,
            ) {}

            #[Override]
            public function process(MediaContext $context): void
            {
                ($this->process)($context->image);
            }
        };
    }

    /**
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    private static function jpeg(int $width, int $height, int $orientation): string
    {
        $manager = array_values(self::managers())[0];
        $jpeg = (string) $manager->createImage($width, $height)->fill('3366aa')->encodeUsingFormat(Format::JPEG);
        $exif = self::exif($orientation);

        return substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
    }

    private static function exif(int $orientation): string
    {
        return "Exif\0\0II*\0" . pack('VvvvVvvV', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);
    }
}
