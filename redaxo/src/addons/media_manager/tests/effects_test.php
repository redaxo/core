<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_media_manager_effects_test extends TestCase
{
    private const WIDTH = 60;
    private const HEIGHT = 40;

    protected function tearDown(): void
    {
        rex_dir::delete($this->getPath());
    }

    private function getPath(string $file = ''): string
    {
        return rex_path::addonData('tests', 'rex_media_manager_effects_test/' . $file);
    }

    /** @param array<string, string> $params */
    #[DataProvider('provideResize')]
    public function testResize(int $expectedWidth, int $expectedHeight, array $params): void
    {
        $image = $this->execute(new rex_effect_resize(), $params + ['allow_enlarge' => 'enlarge']);

        self::assertSame([$expectedWidth, $expectedHeight], [imagesx($image), imagesy($image)]);
    }

    /** @return iterable<string, array{int, int, array<string, string>}> */
    public static function provideResize(): iterable
    {
        foreach (['maximum', 'minimum', 'exact'] as $style) {
            yield $style . ' without size' => [60, 40, ['style' => $style, 'width' => '', 'height' => '']];
            yield $style . ' zero size' => [60, 40, ['style' => $style, 'width' => '0', 'height' => '0']];
        }

        yield 'maximum tiny percentage' => [1, 1, ['style' => 'maximum', 'width' => '1%', 'height' => '1%']];
        yield 'maximum' => [30, 20, ['style' => 'maximum', 'width' => '30', 'height' => '30']];
        yield 'maximum zero width' => [30, 20, ['style' => 'maximum', 'width' => '0', 'height' => '20']];
        yield 'minimum' => [45, 30, ['style' => 'minimum', 'width' => '30', 'height' => '30']];
        yield 'exact tiny percentage' => [1, 1, ['style' => 'exact', 'width' => '1%', 'height' => '1%']];
        yield 'exact' => [30, 30, ['style' => 'exact', 'width' => '30', 'height' => '30']];
        yield 'exact percentage' => [30, 10, ['style' => 'exact', 'width' => '50%', 'height' => '25%']];
        yield 'exact zero width' => [60, 20, ['style' => 'exact', 'width' => '0', 'height' => '20']];
        yield 'exact negative height' => [30, 40, ['style' => 'exact', 'width' => '30', 'height' => '-5']];
    }

    /** @param array{int, int, int} $expected */
    #[DataProvider('provideColorize')]
    public function testColorize(array $expected, string $r, string $g, string $b): void
    {
        $image = $this->execute(new rex_effect_filter_colorize(), ['filter_r' => $r, 'filter_g' => $g, 'filter_b' => $b]);

        // the effect reduces the image to a color palette, so the colors can differ slightly
        self::assertEqualsWithDelta($expected, $this->getColor($image, 0, 0), 3);
    }

    /** @return iterable<string, array{array{int, int, int}, string, string, string}> */
    public static function provideColorize(): iterable
    {
        yield 'unchanged' => [[255, 255, 255], '255', '255', '255'];
        yield 'reduced' => [[255, 100, 0], '255', '100', '0'];
        yield 'greater than 255' => [[255, 100, 255], '300', '100', '1000'];
    }

    #[DataProvider('provideMirror')]
    public function testMirror(int $expectedHeight, string $height, string $opacity = '100'): void
    {
        $image = $this->execute(new rex_effect_mirror(), [
            'height' => $height,
            'opacity' => $opacity,
            'set_transparent' => 'colored',
            'bg_r' => '',
            'bg_g' => '',
            'bg_b' => '',
        ]);

        self::assertSame([self::WIDTH, $expectedHeight], [imagesx($image), imagesy($image)]);
        self::assertSame([255, 255, 255], $this->getColor($image, 0, $expectedHeight - 1));
    }

    /** @return iterable<string, array{0: int, 1: string, 2?: string}> */
    public static function provideMirror(): iterable
    {
        yield 'default height' => [60, ''];
        yield 'pixels' => [70, '30'];
        yield 'percentage' => [50, '25%'];
        yield 'full height' => [80, '40'];
        yield 'higher than image' => [80, '100'];
        yield 'percentage higher than image' => [80, '200%'];
        yield 'reduced opacity' => [60, '20', '50'];
        yield 'empty opacity' => [60, '20', ''];
    }

    public function testHeaderOriginalFilename(): void
    {
        $cacheFile = rex_path::addonCache('mediapool', 'effects_test_header.jpg.media');
        rex_file::putCache($cacheFile, ['filename' => 'effects_test_header.jpg', 'originalname' => 'Müller.jpg']);

        try {
            self::assertSame(
                "inline; filename=\"effects_test_header.jpg\"; filename*=utf-8''M%C3%BCller.jpg",
                $this->getContentDisposition('effects_test_header.jpg'),
            );
        } finally {
            rex_file::delete($cacheFile);
            rex_media::clearInstance('effects_test_header.jpg');
        }
    }

    public function testHeaderOriginalFilenameWithoutMedia(): void
    {
        self::assertSame('inline; filename="not_in_mediapool.jpg"', $this->getContentDisposition('not_in_mediapool.jpg'));
    }

    private function getContentDisposition(string $filename): string
    {
        $media = new rex_managed_media($this->getPath($filename));

        $effect = new rex_effect_header();
        $effect->setMedia($media);
        $effect->setParams(['download' => 'open', 'cache' => 'unspecified', 'filename' => 'originalname']);
        $effect->execute();

        return $media->getHeader()['Content-Disposition'];
    }

    /** @param array<string, string> $params */
    private function execute(rex_effect_abstract $effect, array $params): GdImage
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        self::assertInstanceOf(GdImage::class, $image);
        imagefill($image, 0, 0, 0xFF_FF_FF);

        $path = $this->getPath('image.png');
        rex_dir::create(dirname($path));
        imagepng($image, $path);

        $media = new rex_managed_media($path);
        $effect->setMedia($media);
        $effect->setParams($params);
        $effect->execute();

        return $media->getImage();
    }

    /** @return array{int, int, int} */
    private function getColor(GdImage $image, int $x, int $y): array
    {
        $color = imagecolorat($image, $x, $y);
        self::assertIsInt($color);

        return [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
    }
}
