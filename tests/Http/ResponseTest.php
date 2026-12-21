<?php

namespace Redaxo\Core\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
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
}
