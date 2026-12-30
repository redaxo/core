<?php

use Redaxo\Core\Exception\RuntimeException;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\SystemReport;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Version;
use Redaxo\Core\View\Component\Breakpoint;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\Grid;
use Redaxo\Core\View\Component\GridLayoutSplit;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableCell;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

$report = SystemReport::factory()->get();

$columns = ['', ''];
$column = 0;

foreach ($report as $title => $group) {
    if (SystemReport::TITLE_PACKAGES === $title) {
        $column = 1;
    }

    $rows = [];
    foreach ($group as $label => $value) {
        if (SystemReport::TITLE_PACKAGES === $title || SystemReport::TITLE_REDAXO === $title) {
            if (null === $value) {
                throw new RuntimeException('Package ' . $label . ' does not define a proper version in its composer.json.');
            }
            if (Version::isUnstable($value)) {
                $value = '<i class="rex-icon rex-icon-unstable-version" title="' . I18n::msg('unstable_version') . '" role="img"></i> ' . escape($value);
            } else {
                $value = escape($value);
            }
        } elseif (is_bool($value)) {
            $value = $value ? 'yes' : 'no';
        } else {
            $value = escape($value);
        }

        $rows[] = [(string) $label, new TableCell(Html::raw((string) $value), attributes: new HtmlAttributes(['data-title' => (string) $label]))];
    }

    $content = (string) new Table([
        TableColumn::forKey('', 0, attributes: new HtmlAttributes(['width' => '120']), rowHeader: true),
        TableColumn::forKey('', 1),
    ], $rows, attributes: new HtmlAttributes(['data-hover' => true, 'data-bordered' => true]))->render();

    $options = SystemReport::TITLE_PHP === $title
        ? new Button('phpinfo', Url::backendPage('system/phpinfo'), IconName::Phpinfo, size: ButtonSize::Small, attributes: new HtmlAttributes(['target' => '_blank', 'rel' => 'noopener']))
        : '';

    $columns[$column] .= (string) new Section($title, content: Html::raw($content), options: $options)->render();
}

echo new Grid(array_map(Html::raw(...), $columns), layout: new GridLayoutSplit(Breakpoint::Sm))->render();
