<?php

namespace Redaxo\Core\Tests\MediaManager;

use Imagick;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\MediaManager\Exception\MediaNotFoundException;
use Redaxo\Core\MediaManager\ImageManagerFactory;
use Redaxo\Core\MediaManager\MediaContext;

use function file_put_contents;
use function glob;
use function is_dir;
use function mkdir;
use function rename;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/** @internal */
final class MediaContextTest extends TestCase
{
    private const string SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>';
    private const string EPS = "%!PS-Adobe-3.0 EPSF-3.0\n%%BoundingBox: 0 0 10 10\nshowpage\n";

    private ImageManager $manager;
    private string $tmpDir;

    #[Override]
    protected function setUp(): void
    {
        $this->manager = new ImageManager(new Driver());
        $this->tmpDir = sys_get_temp_dir() . '/mm_context_' . uniqid();
        mkdir($this->tmpDir);
    }

    #[Override]
    protected function tearDown(): void
    {
        ImageManagerFactory::$maxPixels = 100_000_000;

        foreach (glob($this->tmpDir . '/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->tmpDir)) {
            rmdir($this->tmpDir);
        }
    }

    public function testDecodesRasterImagesRegardlessOfTheExtension(): void
    {
        $this->manager->createImage(20, 10)->save($this->tmpDir . '/image.png');
        $this->manager->createImage(20, 10)->save($this->tmpDir . '/real-png.png');
        rename($this->tmpDir . '/real-png.png', $this->tmpDir . '/real-png.jpg');

        self::assertSame(20, new MediaContext('image.png', $this->tmpDir . '/image.png', $this->manager)->image->width());
        self::assertSame(20, new MediaContext('real-png.jpg', $this->tmpDir . '/real-png.jpg', $this->manager)->image->width());
    }

    #[DataProvider('provideRejectsSourcesThatNeedDelegates')]
    public function testRejectsSourcesThatNeedDelegates(string $filename, string $content): void
    {
        $path = $this->tmpDir . '/' . $filename;
        file_put_contents($path, $content);

        // the source must never reach the driver (ImageMagick picks its decoder by the content)
        $manager = $this->createMock(ImageManagerInterface::class);
        $manager->expects(self::never())->method('decode');

        $this->expectException(MediaNotFoundException::class);

        $_ = new MediaContext($filename, $path, $manager)->image;
    }

    /** @return list<array{string, string}> */
    public static function provideRejectsSourcesThatNeedDelegates(): array
    {
        return [
            ['vector.eps', self::EPS],
            ['postscript.jpg', self::EPS],
            ['vector.svg', self::SVG],
            ['svg-disguised.jpg', self::SVG],
            ['notes.txt', "Hello\n"],
        ];
    }

    public function testDecodeChecksBinaryStrings(): void
    {
        $context = new MediaContext('blob.jpg', $this->tmpDir . '/missing.jpg', $this->manager);

        self::assertSame(20, $context->decode((string) $this->manager->createImage(20, 10)->encodeUsingFileExtension('png'))->width());

        $manager = $this->createMock(ImageManagerInterface::class);
        $manager->expects(self::never())->method('decode');

        $this->expectException(MediaNotFoundException::class);
        new MediaContext('blob.jpg', $this->tmpDir . '/missing.jpg', $manager)->decode(self::SVG);
    }

    public function testRejectsImagesExceedingMaxPixels(): void
    {
        $this->manager->createImage(20, 10)->save($this->tmpDir . '/image.png');
        ImageManagerFactory::$maxPixels = 199;

        $this->expectException(MediaNotFoundException::class);

        $_ = new MediaContext('image.png', $this->tmpDir . '/image.png', $this->manager)->image;
    }

    #[RequiresPhpExtension('imagick')]
    public function testDecodesOnlyTheFirstPageOfDelegateFormats(): void
    {
        $path = $this->tmpDir . '/pages.tif';
        $this->writeTiff($path, [20, 10], [30, 15]);

        $image = new MediaContext('pages.tif', $path, new ImageManager(new ImagickDriver()))->image;

        self::assertCount(1, $image);
        self::assertSame(20, $image->width());
    }

    #[RequiresPhpExtension('imagick')]
    public function testRejectsDelegateFormatsExceedingMaxPixels(): void
    {
        $path = $this->tmpDir . '/large.tif';
        $this->writeTiff($path, [20, 10]);
        ImageManagerFactory::$maxPixels = 199;

        $this->expectException(MediaNotFoundException::class);

        $_ = new MediaContext('large.tif', $path, new ImageManager(new ImagickDriver()))->image;
    }

    #[RequiresPhpExtension('imagick')]
    public function testOtherDriversReceiveTheSourcePath(): void
    {
        $path = $this->tmpDir . '/pages.tif';
        $this->writeTiff($path, [20, 10], [30, 15]);
        $image = $this->manager->createImage(20, 10);

        $manager = $this->createMock(ImageManagerInterface::class);
        $manager->expects(self::once())->method('decode')->with($path)->willReturn($image);

        self::assertSame($image, new MediaContext('pages.tif', $path, $manager)->image);
    }

    /** @param array{int, int} ...$pages width and height of each page */
    private function writeTiff(string $path, array ...$pages): void
    {
        $tiff = new Imagick();
        foreach ($pages as [$width, $height]) {
            $tiff->newImage($width, $height, 'white', 'tiff');
        }
        $tiff->writeImages($path, true);
    }
}
