<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_response_test extends TestCase
{
    #[DataProvider('provideEtagMatches')]
    public function testEtagMatches(bool $expected, string $ifNoneMatch, string $etag = '"abc"'): void
    {
        self::assertSame($expected, rex_response::etagMatches($ifNoneMatch, $etag));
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
