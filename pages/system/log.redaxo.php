<?php

use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Log\LogEntry;
use Redaxo\Core\Log\LogFile;
use Redaxo\Core\Log\Logger;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Editor;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

$error = '';
$success = '';

$func = Request::request('func', 'string');
$logFile = Logger::getPath();

$csrfToken = CsrfToken::factory('system');

if ($func && !$csrfToken->isValid()) {
    $error = I18n::msg('csrf_token_invalid');
} elseif ('delLog' == $func) {
    // close logger, to free remaining file-handles to syslog
    // so we can safely delete the file
    Logger::close();

    if (LogFile::delete($logFile)) {
        $success = I18n::msg('syslog_deleted');
    } else {
        $error = I18n::msg('syslog_delete_error');
    }
} elseif ('download' == $func && is_file($logFile)) {
    Response::sendFile($logFile, 'application/octet-stream', 'attachment');
    exit;
}

if ('' != $success) {
    echo Message::success($success);
}

if ('' != $error) {
    echo Message::error($error);
}

$editor = Editor::factory();

$rows = [];
$file = LogFile::factory($logFile);
foreach (new LimitIterator($file, 0, 100) as $entry) {
    /** @var LogEntry $entry */
    $data = $entry->getData();

    $type = Type::string($data[0] ?? '');
    $message = Type::string($data[1] ?? '');
    $file = $data[2] ?? null;
    $line = $data[3] ?? null;

    $class = match (strtolower($type)) {
        'success' => 'success',
        'debug' => 'neutral',
        'info', 'notice', 'deprecated' => 'info',
        'warning' => 'warning',
        default => 'danger',
    };

    $path = '';
    if ($file) {
        $path = escape($file . (null === $line ? '' : ':' . $line));

        $fullPath = str_starts_with($file, 'rex://') ? $file : Path::base($file);
        if ($url = $editor->getUrl($fullPath, (int) ($line ?? 1))) {
            $path = '<a href="' . $url . '">' . $path . '</a>';
        }
        $path = '<small class="rex-u-word-break"><span class="rex-badge">' . I18n::msg('syslog_file') . ':</span> ' . $path . '</small><br>';
    }

    $url = $data[4] ?? null;
    if ($url) {
        $url = escape($url);
        $url = '<small class="rex-u-word-break"><span class="rex-badge">' . I18n::msg('syslog_url') . ':</span> <a href="' . $url . '">' . $url . '</a></small>';
    } else {
        $url = '';
    }

    $rows[] = [
        'time' => Html::raw('<small>' . Formatter::intlDateTime($entry->getTimestamp(), [IntlDateFormatter::SHORT, IntlDateFormatter::MEDIUM]) . '</small><br>
                        <span class="rex-badge" data-variant="' . $class . '">' . escape($type) . '</span>'),
        'message' => Html::raw('<div class="rex-u-word-break rex-log-message">' . nl2br(escape($message)) . '</div>
                        ' . $path . '
                        ' . $url),
    ];
}

$content = (string) new Table([
    TableColumn::forKey(new Translatable('syslog_timestamp'), 'time', TableColumnType::Date, new HtmlAttributes(['class' => ['rex-table-tabular-nums']])),
    TableColumn::forKey(new Translatable('syslog_message'), 'message'),
], $rows, attributes: new HtmlAttributes(['data-hover' => true]))->render();

$formElements = [];

$n = [];
$n['field'] = (string) new Button(
    new Translatable('syslog_delete'),
    icon: IconName::Delete,
    variant: ButtonVariant::Danger,
    confirm: I18n::rawMsg('delete') . '?',
    type: 'submit',
    attributes: new HtmlAttributes(['name' => 'del_btn']),
)->render();
$formElements[] = $n;

if ($url = $editor->getUrl($logFile, 0)) {
    $n = [];
    $n['field'] = (string) new Button(new Translatable('system_editor_open_file', Path::basename($logFile)), $url, IconName::Edit)->render();
    $formElements[] = $n;
}

if (is_file($logFile)) {
    $url = Url::currentBackendPage(['func' => 'download'] + $csrfToken->getUrlParams());
    $n = [];
    $n['field'] = (string) new Button(new Translatable('syslog_download', Path::basename($logFile)), $url, IconName::Download, attributes: new HtmlAttributes(['download' => true]))->render();
    $formElements[] = $n;
}

$fragment = new Fragment();
$fragment->setVar('elements', $formElements, false);
$buttons = $fragment->parse('core/form/submit.php');

$fragment = new Fragment();
$fragment->setVar('title', I18n::msg('syslog_title', $logFile), false);
$fragment->setVar('content', $content, false);
$fragment->setVar('buttons', $buttons, false);
$content = $fragment->parse('core/page/section.php');

$content = '
    <form action="' . Url::currentBackendPage() . '" method="post">
        <input type="hidden" name="func" value="delLog" />
        ' . $csrfToken->getHiddenField() . '
        ' . $content . '
    </form>';

echo $content;
