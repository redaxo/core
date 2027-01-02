<?php

use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Editor;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonToolbar;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

if (!isset($logFile)) {
    $logFile = ini_get('error_log');
}

$rows = [];

$options = '';
if (!is_file($logFile) || !is_readable($logFile) || filesize($logFile) <= 0) {
    $rows[] = I18n::msg('syslog_empty');
} else {
    // TODO make this more effienct with things like LogFile->next()
    $file = new SplFileObject($logFile, 'r');
    $file->seek(PHP_INT_MAX);
    $lastLine = $file->key();

    $limit = 30;
    try {
        $lines = iterator_to_array(new LimitIterator($file, max(0, $lastLine - $limit), $lastLine));
    } catch (OutOfBoundsException) {
        // handle logfiles which contain a single line of text, no newlines.
        // "Cannot seek to 0 which is behind offset 0 plus count 0"
        $lines = file($logFile);
    }
    foreach (array_reverse($lines) as $logLine) {
        if (empty(trim($logLine))) {
            continue;
        }

        $rows[] = Type::string($logLine);
    }

    if ($url = Editor::factory()->getUrl($logFile, $lastLine)) {
        $options = new ButtonToolbar([
            new Button(new Translatable('system_editor_open_file', Path::basename($logFile)), $url, IconName::Edit, size: ButtonSize::Small),
        ]);
    }
}

$content = (string) new Table([
    new TableColumn('', static fn (string $line): string => $line),
], $rows, attributes: new HtmlAttributes(['data-hover' => true]))->render();

$content = (string) new Section(new Translatable('syslog_title', $logFile), content: Html::raw($content), options: $options)->render();

echo $content;
