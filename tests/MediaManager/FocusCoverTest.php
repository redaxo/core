<?php

namespace Redaxo\Core\Tests\MediaManager;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\MediaManager\Modifier\FocusCover;
use Redaxo\Core\MediaPool\FocusPoint;

/** @internal */
final class FocusCoverTest extends TestCase
{
    public function testCropsToTheRatioAndScalesDown(): void
    {
        $image = new ImageManager(new Driver())->createImage(2000, 1000);

        $image->modify(new FocusCover(400, 400));

        self::assertSame(400, $image->width());
        self::assertSame(400, $image->height());
    }

    public function testNeverScalesUp(): void
    {
        $image = new ImageManager(new Driver())->createImage(300, 200);

        $image->modify(new FocusCover(800, 800));

        self::assertSame(200, $image->width());
        self::assertSame(200, $image->height());
    }

    public function testKeepsTheFocusedPartOfTheImage(): void
    {
        // left half red, right half blue
        $manager = new ImageManager(new Driver());
        $image = $manager->createImage(200, 100)->fill('0000ff');
        $image->insert($manager->createImage(100, 100)->fill('ff0000'));

        $left = (clone $image)->modify(new FocusCover(100, 100, new FocusPoint(10, 50)));
        $right = (clone $image)->modify(new FocusCover(100, 100, new FocusPoint(90, 50)));

        self::assertSame('ff0000', $left->colorAt(50, 50)->toHex());
        self::assertSame('0000ff', $right->colorAt(50, 50)->toHex());
    }

    /** @return iterable<string, array{FocusPoint, FocusPoint, string}> */
    public static function focusInResultProvider(): iterable
    {
        // source 2000x1000, target ratio 1:1, so the cutout is 1000 wide
        yield 'centered focus stays centered' => [new FocusPoint(50, 50), new FocusPoint(), '50.0,50.0'];
        yield 'focus the cutout can center' => [new FocusPoint(40, 30), new FocusPoint(), '50.0,30.0'];
        yield 'focus near the left edge' => [new FocusPoint(10, 50), new FocusPoint(), '20.0,50.0'];
        yield 'focus near the right edge' => [new FocusPoint(95, 50), new FocusPoint(), '90.0,50.0'];
        yield 'placement in the left fifth' => [new FocusPoint(50, 50), new FocusPoint(20, 50), '20.0,50.0'];
    }

    #[DataProvider('focusInResultProvider')]
    public function testFocusInResult(FocusPoint $focus, FocusPoint $placement, string $expected): void
    {
        $cover = new FocusCover(500, 500, $focus, $placement);

        self::assertSame($expected, (string) $cover->focusInResult(2000, 1000));
    }
}
