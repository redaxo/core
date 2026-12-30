<?php

namespace Redaxo\Core\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ramsey\Http\Range\Exception\HttpRangeException;
use Ramsey\Http\Range\Unit\UnitRangeInterface;
use Redaxo\Core\Http\Response;
use ReflectionMethod;

/** @internal */
final class ResponseTest extends TestCase
{
    #[DataProvider('provideEtagMatches')]
    public function testEtagMatches(bool $expected, string $ifNoneMatch, string $etag = '"abc"'): void
    {
        $method = new ReflectionMethod(Response::class, 'etagMatches');

        self::assertSame($expected, $method->invoke(null, $ifNoneMatch, $etag));
    }

    /** @return list<array{0: bool, 1: string, 2?: string}> */
    public static function provideEtagMatches(): array
    {
        return [
            [true, '"abc"'],
            [true, 'W/"abc"'],
            [true, ' "abc" '],
            [true, '"xyz", "abc"'],
            [true, '"xyz",W/"abc"'],
            [true, '*'],
            [true, '"a,b"', '"a,b"'],
            [true, '"xyz", W/"a,b"', '"a,b"'],
            [false, '"a", "b"', '"a,b"'],
            [false, '"xyz"'],
            [false, 'W/"xyz", "abcd"'],
            [false, 'abc'],
            [false, ''],
        ];
    }

    /** @param array{int, int}|null $expected */
    #[DataProvider('provideParseRange')]
    public function testParseRange(?array $expected, string $rangeHeader): void
    {
        $method = new ReflectionMethod(Response::class, 'parseRange');
        $range = $method->invoke(null, $rangeHeader, 1000);

        if (null === $expected) {
            self::assertNull($range);
            return;
        }

        self::assertInstanceOf(UnitRangeInterface::class, $range);
        self::assertSame($expected, [$range->getStart(), $range->getEnd()]);
    }

    /** @return array<string, array{array{int, int}|null, string}> */
    public static function provideParseRange(): array
    {
        return [
            'start and end' => [[0, 9], 'bytes=0-9'],
            'only start' => [[100, 999], 'bytes=100-'],
            'suffix' => [[900, 999], 'bytes=-100'],
            'multiple ranges' => [null, 'bytes=0-9,20-29'],
            'multiple ranges, one not satisfiable' => [null, 'bytes=0-9, 2000-'],
        ];
    }

    public function testParseRangeNotSatisfiable(): void
    {
        $method = new ReflectionMethod(Response::class, 'parseRange');

        $this->expectException(HttpRangeException::class);
        $method->invoke(null, 'bytes=2000-', 1000);
    }

    #[DataProvider('provideOutputRange')]
    public function testOutputRange(int $start, int $length): void
    {
        $content = substr(str_repeat('0123456789abcdefg', 1500), 0, 20_000);
        $handle = fopen('php://memory', 'w+');
        self::assertIsResource($handle);
        fwrite($handle, $content);

        $method = new ReflectionMethod(Response::class, 'outputRange');

        ob_start();
        try {
            $method->invoke(null, $handle, $start, $length);
        } finally {
            $output = ob_get_clean();
            fclose($handle);
        }

        self::assertSame(substr($content, $start, $length), $output);
    }

    /** @return array<string, array{int, int}> */
    public static function provideOutputRange(): array
    {
        return [
            'first byte' => [0, 1],
            'last byte' => [19_999, 1],
            'less than one chunk' => [10, 100],
            'exactly one chunk' => [0, 8192],
            'one byte more than one chunk' => [0, 8193],
            'multiple chunks with remainder' => [100, 10_000],
            'whole file' => [0, 20_000],
            'file shorter than expected' => [19_000, 2000],
        ];
    }
}
