<?php

if (!isset($logFile)) {
    $logFile = ini_get('error_log');
}

$content = '
            <table class="table table-hover">
                <tbody>';

$options = '';
if (!is_file($logFile) || !is_readable($logFile) || filesize($logFile) <= 0) {
    $content .= '<tr><td>' . rex_i18n::msg('syslog_empty') . '</td></tr>';
} else {
    // TODO make this more effienct with things like rex_log_file->next()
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

        $content .= '
        <tr>
            <td>' . rex_escape($logLine) . '</td>
        </tr>';
    }

    if ($url = rex_editor::factory()->getUrl($logFile, $lastLine)) {
        $options = '<a class="btn btn-xs btn-save" href="' . rex_escape($url) . '">' . rex_i18n::msg('system_editor_open_file', rex_path::basename($logFile)) . '</a>';
    }
}

$content .= '
                </tbody>
            </table>';

$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('syslog_title', $logFile), false);
$fragment->setVar('options', $options, false);
$fragment->setVar('content', $content, false);
$content = $fragment->parse('core/page/section.php');

echo $content;
