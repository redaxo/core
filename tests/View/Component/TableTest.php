<?php

namespace Redaxo\Core\Tests\View\Component;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\Renderable;

/** @internal */
final class TableTest extends TestCase
{
    #[DataProvider('provideCellTitle')]
    public function testCellTitle(?string $expected, string|Renderable|null $label, TableColumnType $type = TableColumnType::Text, ?string $title = null): void
    {
        $html = (string) new Table([TableColumn::forKey($label, 'name', $type, title: $title)], [['name' => 'foo']])->render();

        preg_match('/<td[^>]*?(?: data-title="([^"]*)")?[^>]*>foo<\/td>/', $html, $match);
        self::assertNotEmpty($match);
        self::assertSame($expected, isset($match[1]) ? html_entity_decode($match[1]) : null);
    }

    /** @return iterable<string, array{0: ?string, 1: string|Renderable|null, 2?: TableColumnType, 3?: string}> */
    public static function provideCellTitle(): iterable
    {
        yield 'string label' => ['Name', 'Name'];
        yield 'translatable label' => [I18n::rawMsg('last_login'), new Translatable('last_login')];
        yield 'html label' => [null, Html::raw('<b>Name</b>')];
        yield 'empty label' => [null, ''];
        yield 'action column' => [null, new Translatable('actions'), TableColumnType::Action];
        yield 'explicit title' => ['Title', Html::raw('<b>Name</b>'), TableColumnType::Text, 'Title'];
    }
}
