<?php

namespace Redaxo\Core\Tests\View\Component;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ResolvedTableCell;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableCell;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Component\TableRow;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;

/** @internal */
final class TableTest extends TestCase
{
    /** @param list<string|Html|null> $labels */
    #[DataProvider('provideHasHeader')]
    public function testHasHeader(bool $expected, array $labels): void
    {
        $columns = array_map(static fn (string|Html|null $label): TableColumn => TableColumn::forKey($label, 0), $labels);

        self::assertSame($expected, new Table($columns, [])->hasHeader());
    }

    /** @return iterable<string, array{bool, list<string|Html|null>}> */
    public static function provideHasHeader(): iterable
    {
        yield 'labels' => [true, ['Name', '']];
        yield 'renderable' => [true, ['', Html::raw('')]];
        yield 'empty labels' => [false, ['', null]];
    }

    public function testHeadersJoinColumnsWithoutLabel(): void
    {
        $columns = [
            TableColumn::forKey(null, 'icon'),
            TableColumn::forKey('Name', 'name'),
            TableColumn::forKey('Functions', 'edit'),
            TableColumn::forKey(null, 'delete'),
            TableColumn::forKey(null, 'status'),
            TableColumn::forKey('', 'empty'),
        ];

        $headers = array_map(
            static fn (array $header): array => [$header['column'], $header['colspan']],
            new Table($columns, [])->headers(),
        );

        self::assertSame([[$columns[0], 1], [$columns[1], 1], [$columns[2], 3], [$columns[5], 1]], $headers);
    }

    public function testAttributesOf(): void
    {
        $table = new Table(
            [TableColumn::forKey('Name', 'name')],
            [],
            rowAttributes: static fn (array $row): HtmlAttributes => new HtmlAttributes(['data-name' => (string) $row['name']]),
        );

        self::assertSame('data-name="foo"', $table->attributesOf(['name' => 'foo'])->toString());
        self::assertSame('id="row"', $table->attributesOf(new TableRow([], new HtmlAttributes(['id' => 'row'])))->toString());
        self::assertSame('', new Table([], [])->attributesOf(['name' => 'foo'])->toString());
    }

    public function testCells(): void
    {
        $columns = [
            new TableColumn('Icon', static fn (array $row): Html => Html::raw('<i></i>'), TableColumnType::Icon),
            new TableColumn(
                'Name & Co',
                static fn (array $row): string|TableCell => $row['form'] ? new TableCell(Html::raw('<input>'), 2, new HtmlAttributes(['class' => ['form']])) : (string) $row['name'],
                link: static fn (array $row): string => '/edit/' . (string) $row['name'],
                attributes: new HtmlAttributes(['class' => ['name']]),
            ),
            new TableColumn('Priority', static fn (array $row): int => 3, TableColumnType::Priority, title: 'Prio'),
            new TableColumn('Label', static fn (array $row): float => 1.5, rowHeader: true),
        ];
        $table = new Table($columns, []);

        $cells = $table->cells(['form' => false, 'name' => 'a<b']);
        self::assertSame([
            ['<i></i>', 1, '', false, $columns[0], null, null],
            ['a&lt;b', 1, 'class="name"', false, $columns[1], '/edit/a<b', 'Name & Co'],
            ['3', 1, '', false, $columns[2], null, 'Prio'],
            ['1.5', 1, '', true, $columns[3], null, 'Label'],
        ], self::cells($cells));

        // a cell spanning two columns replaces the following one
        $cells = $table->cells(['form' => true, 'name' => '']);
        self::assertSame([
            ['<i></i>', 1, '', false, $columns[0], null, null],
            ['<input>', 2, 'class="form name"', false, $columns[1], '/edit/', 'Name & Co'],
            ['1.5', 1, '', true, $columns[3], null, 'Label'],
        ], self::cells($cells));
    }

    public function testCellsOfTableRow(): void
    {
        $table = new Table([TableColumn::forKey('Name', 'name', TableColumnType::Action)], []);

        $cells = $table->cells(new TableRow([
            new TableCell('a<b', 2, new HtmlAttributes(['class' => ['x']])),
            new TableCell(null, header: true),
        ]));

        self::assertSame([
            ['a&lt;b', 2, 'class="x"', false, null, null, null],
            ['', 1, '', true, null, null, null],
        ], self::cells($cells));
    }

    public function testCellsLinkOnlyFilledContent(): void
    {
        $column = new TableColumn('Name', static fn (array $row): string => (string) $row['name'], link: static fn (array $row): string => '/edit');
        $table = new Table([$column], []);

        self::assertSame('/edit', $table->cells(['name' => 'foo'])[0]->url);
        self::assertNull($table->cells(['name' => ''])[0]->url);
    }

    /**
     * @template T
     * @param list<ResolvedTableCell<T>> $cells
     * @return list<array{string, int, string, bool, TableColumn<T>|null, string|null, string|null}>
     */
    private static function cells(array $cells): array
    {
        $result = [];
        foreach ($cells as $cell) {
            $result[] = [(string) $cell->content, $cell->colspan, $cell->attributes->toString(), $cell->header, $cell->column, $cell->url, $cell->label];
        }

        return $result;
    }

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
