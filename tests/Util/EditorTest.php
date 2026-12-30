<?php

namespace Redaxo\Core\Tests\Util;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Util\Editor;
use Redaxo\Core\Util\ExtensionPoint\EditorUrl;

/** @internal */
final class EditorTest extends TestCase
{
    #[DataProvider('provideGetUrlFromListener')]
    public function testGetUrlFromListener(string $file, ?string $listenerUrl): void
    {
        Extension::register(EditorUrl::class, static function (EditorUrl $ep) use ($file, $listenerUrl) {
            return $file === $ep->file ? $listenerUrl : null;
        });

        self::assertSame($listenerUrl, Editor::factory()->getUrl($file, 1));
    }

    /** @return iterable<string, array{string, string|null}> */
    public static function provideGetUrlFromListener(): iterable
    {
        yield 'url' => ['rex:///editor_test/url', 'index.php?page=foo&id=1'];
        yield 'no url' => ['rex:///editor_test/none', null];
    }
}
