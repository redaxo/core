<?php

use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\ResolvedTableCell;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;

use function Redaxo\Core\View\escape;

return static function (Table $table): void {
    /** @return list<string> */
    $typeClass = static fn (?TableColumnType $type): array => null === $type || TableColumnType::Text === $type ? [] : ['rex-table-' . $type->value];
    $filled = static fn (string|Renderable $value): bool => $value instanceof Renderable || '' !== $value;
    $hasHead = $table->hasHeader();

    // the add button also as an icon above the leading id or icon column, reachable without scrolling long lists;
    // the accesskey goes to this one
    $add = $table->add;
    $headAdd = null;
    if (null !== $add && $hasHead && in_array($table->columns[0]->type ?? null, [TableColumnType::Id, TableColumnType::Icon], true)) {
        $headAdd = clone $add;
        $headAdd->variant = ButtonVariant::Quiet;
        $headAdd->size = ButtonSize::Small;
        $headAdd->hiddenLabel = true;
        $add = clone $add;
        $add->accesskey = null;
    }
    if ($table->adding) {
        $add = null;
    }

    $td = static function (ResolvedTableCell $cell) use ($typeClass): string {
        $html = (string) $cell->content;
        if (null !== $cell->url) {
            $html = '<a ' . new HtmlAttributes(['href' => $cell->url] + $cell->linkAttributes + ['class' => 'rex-u-link-expanded'])->toString() . '>' . $html . '</a>';
        }
        $tag = $cell->header ? 'th' : 'td';
        $attributes = $cell->attributes->with([
            'colspan' => $cell->colspan > 1 ? $cell->colspan : null,
            'class' => $typeClass($cell->column?->type),
            // labels the cell where the rows become blocks on small screens
            'data-title' => $cell->label,
        ]);

        return '<' . $tag . ' ' . $attributes->toString() . '>' . $html . '</' . $tag . '>';
    };
    ?>
    <table <?= $table->attributes->with(['class' => ['rex-table']]) ?>>
        <?php if ($filled($table->caption)): ?>
            <caption><?= Html::from($table->caption) ?></caption>
        <?php endif ?>
        <?php if ($hasHead): ?>
            <thead>
                <tr>
                    <?php foreach ($table->headers() as $index => ['column' => $column, 'colspan' => $colspan]):
                        $label = (string) Html::from($column->label ?? '');
                        if ($column->hiddenLabel && '' !== $label) {
                            $label = '<span class="rex-u-visually-hidden">' . $label . '</span>';
                        }
                        if (null !== $column->sortUrl) {
                            $icon = null === $column->sorted ? '' : ' <i class="rex-icon rex-icon-sort-' . $column->sorted . '" aria-hidden="true"></i>';
                            $label = '<a class="rex-u-link-expanded" href="' . escape($column->sortUrl) . '">' . $label . $icon . '</a>';
                        }
                        if (0 === $index && null !== $headAdd) {
                            $label = (string) $headAdd->render() . ($column->hiddenLabel ? '' : ' ') . $label;
                        }
                        // a header without text, e.g. above icons, is no header for screen readers
                        $tag = '' === $label ? 'td' : 'th' ?>
                        <<?= $tag ?> <?= $column->attributes->with([
                            'class' => $typeClass($column->type),
                            'colspan' => $colspan > 1 ? $colspan : null,
                            'aria-sort' => match ($column->sorted) {
                                'asc' => 'ascending',
                                'desc' => 'descending',
                                null => null,
                            },
                        ]) ?>><?= Html::raw($label) ?></<?= $tag ?>>
                    <?php endforeach ?>
                </tr>
            </thead>
        <?php endif ?>
        <?php if ($filled($table->footer)): ?>
            <tfoot <?= new HtmlAttributes(['class' => ['rex-sticky-table-footer' => $table->stickyFooter]]) ?>><?= Html::from($table->footer) ?></tfoot>
        <?php endif ?>
        <tbody>
            <?php $empty = true ?>
            <?php /** @var mixed $row */ foreach ($table->rows as $row): $empty = false ?>
                <?php if ($row instanceof Html): ?>
                    <?= $row ?>
                    <?php continue ?>
                <?php endif ?>
                <tr <?= $table->attributesOf($row) ?>><?= Html::raw(implode('', array_map($td, $table->cells($row)))) ?></tr>
            <?php endforeach ?>
            <?php if ($empty && $filled($table->empty)): ?>
                <tr><td colspan="<?= count($table->columns) ?>"><?= Html::from($table->empty) ?></td></tr>
            <?php endif ?>
            <?php if (null !== $add):
                // below the first column with content, after the leading ids and icons
                $leading = 0;
                while (isset($table->columns[$leading]) && in_array($table->columns[$leading]->type, [TableColumnType::Id, TableColumnType::Icon], true)) {
                    ++$leading;
                }
                $span = max(1, count($table->columns) - $leading) ?>
                <tr>
                    <?php if ($leading < count($table->columns)):
                        // empty, but with the classes of their columns, so these keep their width
                        foreach (array_slice($table->columns, 0, $leading) as $column): ?>
                            <td <?= $column->attributes->with(['class' => $typeClass($column->type)]) ?>></td>
                        <?php endforeach;
                    endif ?>
                    <td<?= $span > 1 ? ' colspan="' . $span . '"' : '' ?>><?= $add->render() ?></td>
                </tr>
            <?php endif ?>
        </tbody>
    </table>
<?php };
