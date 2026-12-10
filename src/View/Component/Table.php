<?php

namespace Redaxo\Core\View\Component;

use Closure;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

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
}
