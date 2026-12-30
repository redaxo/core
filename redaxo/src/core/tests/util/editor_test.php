<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_editor_test extends TestCase
{
    #[DataProvider('provideGetUrlFromListener')]
    public function testGetUrlFromListener(string $file, ?string $listenerUrl, ?string $expected): void
    {
        rex_extension::register('EDITOR_URL', static function (rex_extension_point $ep) use ($file, $listenerUrl) {
            return $file === $ep->getParam('file') ? $listenerUrl : null;
        });

        self::assertSame($expected, rex_editor::factory()->getUrl($file, 1));
    }

    /** @return iterable<string, array{string, string|null, string|null}> */
    public static function provideGetUrlFromListener(): iterable
    {
        yield 'unescaped' => ['rex:///editor_test/unescaped', 'index.php?page=foo&id=1', 'index.php?page=foo&id=1'];
        yield 'escaped' => ['rex:///editor_test/escaped', 'index.php?page=foo&amp;id=1', 'index.php?page=foo&id=1'];
        yield 'no url' => ['rex:///editor_test/none', null, null];
    }
}
