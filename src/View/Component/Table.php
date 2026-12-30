<?php

namespace Redaxo\Core\View\Component;

use Closure;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

use function array_map;
use function in_array;
use function is_float;
use function is_int;
use function is_string;

/**
 * Table of rows with the cells defined by its {@see TableColumn}s.
 *
 * Below 768px each row becomes a block, the cells are labeled with the column headers.
 *
 * @template TRow
 */
final class Table implements Renderable
{
    use RendersView;

    public function __construct(
        /** @var list<TableColumn<TRow>> */
        public array $columns,
        /**
         * @var iterable<TRow|TableRow|Html> rows handed to the cell closures; a {@see TableRow} brings its own
         *     cells, {@see Html} is output as is, e.g. the rows of an extension point
         */
        public iterable $rows,
        public string|Renderable $caption = '',
        /** Shown in a single row when there are no rows */
        public string|Renderable $empty = '',
        /** @var (Closure(TRow): HtmlAttributes)|null attributes of a row, e.g. a state class */
        public ?Closure $rowAttributes = null,
        /** Rows of the `<tfoot>`, e.g. actions for the selected rows */
        public string|Renderable $footer = '',
        /** Whether the footer stays visible at the bottom of the viewport */
        public bool $stickyFooter = false,
        /**
         * Adds an entry, below the rows where the new one appears, e.g. a {@see ButtonVariant::Insert} button; above a
         *     leading id or icon column also as an icon.
         */
        public ?Button $add = null,
        /** Whether the form of a new entry is shown: it replaces the button below, the icon above stays */
        public bool $adding = false,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}

    public function hasHeader(): bool
    {
        foreach ($this->columns as $column) {
            if ($column->label instanceof Renderable || (null !== $column->label && '' !== $column->label)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Headers of the columns; a column without label joins the header of the previous one.
     *
     * @return list<array{column: TableColumn<TRow>, colspan: int}>
     */
    public function headers(): array
    {
        $headers = [];
        foreach ($this->columns as $column) {
            $last = null === $column->label ? array_pop($headers) : null;
            $headers[] = null === $last ? ['column' => $column, 'colspan' => 1] : ['column' => $last['column'], 'colspan' => $last['colspan'] + 1];
        }

        return $headers;
    }

    /** @param TRow|TableRow $row */
    public function attributesOf(mixed $row): HtmlAttributes
    {
        if ($row instanceof TableRow) {
            return $row->attributes;
        }

        return null === $this->rowAttributes ? new HtmlAttributes() : ($this->rowAttributes)($row);
    }

    /**
     * Cells of a row: those of a {@see TableRow}, otherwise one per column, while a cell spanning several columns
     * replaces the cells of the following ones.
     *
     * @param TRow|TableRow $row
     * @return list<ResolvedTableCell<TRow>>
     */
    public function cells(mixed $row): array
    {
        if ($row instanceof TableRow) {
            return array_map(
                static fn (TableCell $cell): ResolvedTableCell => new ResolvedTableCell(self::content($cell->content), $cell->colspan, $cell->attributes, $cell->header),
                $row->cells,
            );
        }

        $cells = [];
        $skip = 0;
        foreach ($this->columns as $column) {
            if ($skip > 0) {
                --$skip;
                continue;
            }

            $value = ($column->cell)($row);
            $cell = $value instanceof TableCell ? $value : new TableCell($value);
            $content = self::content($cell->content);
            $label = $column->label instanceof Translatable ? $column->label->translate() : $column->label;

            $cells[] = new ResolvedTableCell(
                $content,
                $cell->colspan,
                $column->attributes->merge($cell->attributes),
                $column->rowHeader || $cell->header,
                column: $column,
                url: null === $column->link || '' === (string) $content ? null : ($column->link)($row),
                linkAttributes: $column->linkAttributes,
                label: $column->title ?? (is_string($label) && '' !== $label && !in_array($column->type, [TableColumnType::Icon, TableColumnType::Action], true) ? $label : null),
            );
            $skip = $cell->colspan - 1;
        }

        return $cells;
    }

    private static function content(string|int|float|Renderable|null $value): Html
    {
        return match (true) {
            null === $value => Html::raw(''),
            is_int($value), is_float($value) => Html::raw((string) $value),
            default => Html::from($value),
        };
    }
}
