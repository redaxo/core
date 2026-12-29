<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_response_test extends TestCase
{
    #[DataProvider('provideEtagMatches')]
    public function testEtagMatches(bool $expected, string $ifNoneMatch, string $etag = '"abc"'): void
    {
        $method = new ReflectionMethod(rex_response::class, 'etagMatches');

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

    #[DataProvider('provideOutputRange')]
    public function testOutputRange(int $start, int $length): void
    {
        $content = substr(str_repeat('0123456789abcdefg', 1500), 0, 20_000);
        $handle = fopen('php://memory', 'w+');
        self::assertIsResource($handle);
        fwrite($handle, $content);

        $method = new ReflectionMethod(rex_response::class, 'outputRange');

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
