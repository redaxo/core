<?php

use Redaxo\Core\Content\ArticleSliceHistory;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Message;

$csrfToken = CsrfToken::factory('structure_history');

if ('clearall' == Request::request('func', 'string')) {
    if (!$csrfToken->isValid()) {
        echo Message::error(I18n::msg('csrf_token_invalid'));
    } else {
        ArticleSliceHistory::clearAllHistory();
        echo Message::success(I18n::msg('structure_history_deleted'));
    }
}

$content = I18n::rawMsg('structure_history_info_content');
$content .= '<p>' . (string) new Button(
    new Translatable('structure_history_button_delete_history'),
    Url::currentBackendPage(['func' => 'clearall'] + $csrfToken->getUrlParams()),
    IconName::Delete,
    ButtonVariant::Danger,
    confirm: I18n::rawMsg('delete') . ' ?',
)->render() . '</p>';

$fragment = new Fragment();
$fragment->setVar('title', I18n::msg('structure_history_title_info'));
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');
