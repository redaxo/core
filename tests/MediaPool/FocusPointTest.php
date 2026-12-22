<?php

namespace Redaxo\Core\Tests\MediaPool;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\MediaPool\FocusPoint;

/** @internal */
final class FocusPointTest extends TestCase
{
    /** @return iterable<string, array{string|null, string|null}> */
    public static function fromStringProvider(): iterable
    {
        yield 'null' => [null, null];
        yield 'empty' => ['', null];
        yield 'integers' => ['20,80', '20.0,80.0'];
        yield 'decimals and spaces' => [' 52.34 , 35.56 ', '52.3,35.6'];
        yield 'edges' => ['0,100', '0.0,100.0'];
        yield 'above 100' => ['100.1,50', null];
        yield 'negative' => ['-1,50', null];
        yield 'single value' => ['50', null];
        yield 'not a number' => ['left,top', null];
    }

    #[DataProvider('fromStringProvider')]
    public function testFromString(?string $value, ?string $expected): void
    {
        $point = FocusPoint::fromString($value);

        self::assertSame($expected, null === $point ? null : (string) $point);
    }

    public function testDefaultsToTheCenter(): void
    {
        $point = new FocusPoint();

        self::assertSame(50.0, $point->x);
        self::assertSame(50.0, $point->y);
    }

    public function testClampsToTheImage(): void
    {
        $point = new FocusPoint(-5, 120);

        self::assertSame(0.0, $point->x);
        self::assertSame(100.0, $point->y);
    }

    public function testCssPosition(): void
    {
        self::assertSame('52.3% 35.5%', new FocusPoint(52.3, 35.5)->cssPosition());
    }
}
