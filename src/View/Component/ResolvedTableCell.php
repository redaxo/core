<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

/**
 * Cell of a {@see Table} row as handed to the view, see {@see Table::cells()}.
 *
 * @template TRow
 */
final readonly class ResolvedTableCell
{
    public function __construct(
        public Html $content,
        public int $colspan,
        /** Attributes of the column merged with those of the cell */
        public HtmlAttributes $attributes,
        /** Whether the cell is the header of its row (`<th>`) */
        public bool $header,
        /** @var TableColumn<TRow>|null column of the cell, `null` for the cells of a {@see TableRow} */
        public ?TableColumn $column = null,
        /** Url the content links to */
        public ?string $url = null,
        /** @var array<literal-string, string|bool> */
        public array $linkAttributes = [],
        /** Label of the cell where the rows become blocks on small screens */
        public ?string $label = null,
    ) {}
}
