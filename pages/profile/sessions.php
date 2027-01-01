<?php

use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Security\ApiFunction\UserRemoveSession;
use Redaxo\Core\Security\UserSession;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\Util\Type;
use Redaxo\Core\Util\UserAgent;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Badge;
use Redaxo\Core\View\Component\BadgeVariant;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\DataList;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

if (!isset($userId) || 1 > $userId) {
    $userId = Core::requireUser()->id;
}
Type::int($userId);

$list = new DataList('
    SELECT session_id, cookie_key, useragent, ip, starttime, last_activity
    FROM rex_user_session
    WHERE user_id = ' . $userId . '
    ORDER BY session_id = ' . Sql::factory()->escape((string) session_id()) . ' DESC, last_activity DESC
');
$list->attributes = new HtmlAttributes(['data-hover' => true]);

$isCurrent = static fn (array $row): bool => $row['session_id'] === session_id();
// the session id itself must not be exposed
$hash = static fn (array $row): string => UserSession::hashSessionId((string) $row['session_id']);

$list->column('useragent', new Translatable('session_device'), static function (array $row): Html {
    $raw = (string) $row['useragent'];
    $userAgent = new UserAgent($raw);

    $label = match (true) {
        '' === $raw => '-',
        null === $userAgent->browser => $raw,
        null === $userAgent->os => $userAgent->browser,
        default => I18n::rawMsg('session_browser_on_os', $userAgent->browser, $userAgent->os),
    };

    return Html::raw('<span title="' . escape($raw) . '">' . escape($label) . '</span>'
        . ($row['cookie_key'] ? ' ' . (string) new Badge(I18n::rawMsg('stay_logged_in'), BadgeVariant::Warning)->render() : ''));
});
$list->column('ip', new Translatable('ip'));
$list->column('starttime', new Translatable('starttime'), static fn (array $row): string => Formatter::intlDateTime((string) $row['starttime'], IntlDateFormatter::SHORT));
$list->column('last_activity', new Translatable('last_activity'), static fn (array $row): string|Badge => $isCurrent($row)
    ? new Badge(I18n::rawMsg('active_session'), BadgeVariant::Info)
    : Formatter::intlDateTime((string) $row['last_activity'], IntlDateFormatter::SHORT));
// the current session can not be removed
$list->column('remove_session', new Translatable('actions'), static fn (array $row): ?Actions => $isCurrent($row) ? null : new Actions([new Action(
    new Translatable('delete'),
    $list->getUrl(['user_id' => $userId, 'session_hash' => $hash($row)] + UserRemoveSession::getUrlParams()),
    IconName::Delete,
    danger: true,
    confirm: I18n::rawMsg('confirm_remove_session'),
)]), type: TableColumnType::Action);
$content = (string) $list->render();

echo new Section(new Translatable('session_caption'), content: Html::raw($content))->render();
