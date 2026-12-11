<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_response_test extends TestCase
{
    #[DataProvider('provideEtagMatches')]
    public function testEtagMatches(bool $expected, string $ifNoneMatch): void
    {
        $method = new ReflectionMethod(rex_response::class, 'etagMatches');

        self::assertSame($expected, $method->invoke(null, $ifNoneMatch, '"abc"'));
    }

    /** @return list<array{bool, string}> */
    public static function provideEtagMatches(): array
    {
        return [
            [true, '"abc"'],
            [true, 'W/"abc"'],
            [true, ' "abc" '],
            [true, '"xyz", "abc"'],
            [true, '"xyz",W/"abc"'],
            [true, '*'],
            [false, '"xyz"'],
            [false, 'W/"xyz", "abcd"'],
            [false, 'abc'],
            [false, ''],
        ];
    }
}
