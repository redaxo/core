<?php

namespace Redaxo\Core\Tests\MediaManager;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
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

    public function testPlacesTheFocusInTheCutout(): void
    {
        // red, green and blue thirds, the focus in the middle of the green one
        $manager = new ImageManager(new Driver());
        $image = $manager->createImage(300, 100)->fill('0000ff');
        $image->insert($manager->createImage(200, 100)->fill('00ff00'));
        $image->insert($manager->createImage(100, 100)->fill('ff0000'));
        $focus = new FocusPoint(50, 50);

        $centered = (clone $image)->modify(new FocusCover(100, 100, $focus));
        $right = (clone $image)->modify(new FocusCover(100, 100, $focus, new FocusPoint(100, 50)));

        self::assertSame('00ff00', $centered->colorAt(10, 50)->toHex());
        self::assertSame('00ff00', $centered->colorAt(90, 50)->toHex());
        self::assertSame('ff0000', $right->colorAt(10, 50)->toHex());
        self::assertSame('00ff00', $right->colorAt(90, 50)->toHex());
    }
}
