<?php

namespace Redaxo\Core\Tests\View\Component;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\View\Component\StatusToggle;

/** @internal */
final class StatusToggleTest extends TestCase
{
    /** @param list<string> $expected urls confirmed before switching, `toggle` for the toggle itself */
    #[DataProvider('provideConfirm')]
    public function testConfirm(array $expected, StatusToggle $status): void
    {
        $html = (string) $status->render();

        preg_match_all('/<(?:a|button)\b[^>]*data-confirm="Sure\?"[^>]*>/', $html, $matches);
        $confirmed = array_map(static fn (string $tag): string => preg_match('/href="([^"]*)"/', $tag, $href) && str_starts_with($href[1], '#') ? $href[1] : 'toggle', $matches[0]);
        self::assertSame($expected, $confirmed);
    }

    /** @return iterable<string, array{list<string>, StatusToggle}> */
    public static function provideConfirm(): iterable
    {
        yield 'link' => [['toggle'], new StatusToggle('online', true, 'index.php', confirm: 'Sure?')];
        yield 'choices, all but the current one' => [['#offline', '#archived'], new StatusToggle('online', true, choices: [
            ['label' => 'online', 'url' => '#online', 'active' => true],
            ['label' => 'offline', 'url' => '#offline'],
            ['label' => 'archived', 'url' => '#archived'],
        ], confirm: 'Sure?')];
    }
}
