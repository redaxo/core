<?php

namespace Redaxo\Core\Tests\View\Component;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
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

    public function testHiddenLabel(): void
    {
        $html = (string) new Table([TableColumn::forKey('ID', 'id', TableColumnType::Id, hiddenLabel: true)], [['id' => 1]])->render();

        // hidden in the header only, the cells keep it as their title on small screens
        self::assertStringContainsString('<span class="rex-u-visually-hidden">ID</span>', $html);
        self::assertStringContainsString('data-title="ID"', $html);
    }

    /** @param list<TableColumnType> $types */
    #[DataProvider('provideAdd')]
    public function testAdd(string $expected, array $types): void
    {
        $columns = array_map(static fn (TableColumnType $type): TableColumn => TableColumn::forKey('Label', 'name', $type), $types);
        $html = (string) new Table($columns, [], add: new Button('Add', '#add'))->render();

        preg_match('/<tbody>.*<tr>\s*(.*?)\s*<\/tr>\s*<\/tbody>/s', $html, $match);
        self::assertSame($expected, preg_replace(['/>\s+</', '/<a .*<\/a>/s'], ['><', 'button'], $match[1] ?? ''));
    }

    /** @return iterable<string, array{string, list<TableColumnType>}> */
    public static function provideAdd(): iterable
    {
        yield 'below the first column' => ['<td colspan="3">button</td>', [TableColumnType::Text, TableColumnType::Priority, TableColumnType::Action]];
        yield 'after the id' => ['<td class="rex-table-id"></td><td colspan="2">button</td>', [TableColumnType::Id, TableColumnType::Text, TableColumnType::Action]];
        yield 'after the icon and the id' => ['<td class="rex-table-icon"></td><td class="rex-table-id"></td><td>button</td>', [TableColumnType::Icon, TableColumnType::Id, TableColumnType::Text]];
        yield 'only ids' => ['<td>button</td>', [TableColumnType::Id]];
    }

    #[DataProvider('provideHeadAdd')]
    public function testHeadAdd(bool $expected, TableColumnType $type): void
    {
        $html = (string) new Table([TableColumn::forKey('Label', 'id', $type)], [], add: new Button('Add', '#add'))->render();

        preg_match('/<thead>(.*)<\/thead>/s', $html, $head);
        self::assertSame($expected, str_contains($head[1] ?? '', 'href="#add"'));
    }

    /** @return iterable<string, array{bool, TableColumnType}> */
    public static function provideHeadAdd(): iterable
    {
        yield 'above the id' => [true, TableColumnType::Id];
        yield 'above the icon' => [true, TableColumnType::Icon];
        yield 'not above text' => [false, TableColumnType::Text];
    }

    public function testAdding(): void
    {
        $html = (string) new Table([TableColumn::forKey('ID', 'id', TableColumnType::Id), TableColumn::forKey('Name', 'name')], [], add: new Button('Add', '#add'), adding: true)->render();

        // the icon above keeps the width of the id column, the form takes the place of the button below
        self::assertSame(1, substr_count($html, 'href="#add"'));
        self::assertMatchesRegularExpression('/<thead>.*href="#add".*<\/thead>/s', $html);
    }
}
