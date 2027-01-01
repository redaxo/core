<?php

$currentAuth = false;
if (!isset($userId) || 1 > $userId) {
    $userId = rex::requireUser()->getId();
}

// the last use is only relevant for the current password, not for previous ones
$list = rex_list::factory('
    select null as id, null as aaguid, password_changed as createdate, if(password_last_used > password_changed, password_last_used, null) as last_used from ' . rex::getTable('user') . ' where id = ' . (int) $userId . ' AND password IS NOT NULL
    union
    select id, aaguid, createdate, last_used from ' . rex::getTable('user_passkey') . ' where user_id = ' . (int) $userId . '
');
$list->addTableAttribute('class', 'table-hover');

$list->addColumn('remove_auth', '<i class="rex-icon rex-icon-delete"></i>', 0, ['<th class="rex-table-icon"></th>', '<td class="rex-table-icon">###VALUE###</td>']);
$list->setColumnParams('remove_auth', ['user_id' => $userId] + rex_api_user_remove_auth_method::getUrlParams());
$currentAuth = $userId == rex::requireUser()->getId() ? rex::getProperty('login')->getPasskey() : false;
$list->setColumnFormat('remove_auth', 'custom', static function () use ($list, $currentAuth) {
    $id = $list->getValue('id');

    // prevent removing the current auth method
    if ($currentAuth === $id) {
        return '';
    }

    if (null === $id) {
        $params = ['password' => 1];
    } else {
        $params = ['passkey_id' => $id];
    }

    return $list->getColumnLink('remove_auth', $list->getValue('remove_auth'), $params);
});
$list->addLinkAttribute('remove_auth', 'data-confirm', rex_i18n::msg('confirm_remove_auth'));

$list->removeColumn('aaguid');
$list->setColumnLabel('id', rex_i18n::msg('auth_method'));
$list->setColumnLabel('createdate', rex_i18n::msg('created_on'));
$list->setColumnLabel('last_used', rex_i18n::msg('last_used'));

$list->setColumnFormat('id', 'custom', static function () use ($list) {
    $id = $list->getValue('id');

    if (null === $id) {
        return '<span class="label label-default">' . rex_i18n::msg('password') . '</span>';
    }

    $aaguid = $list->getValue('aaguid');
    $provider = null === $aaguid ? null : rex_webauthn::getProviderName((string) $aaguid);

    return '<span title="' . rex_escape($id) . '"><span class="label label-default">' . rex_i18n::msg('passkey') . '</span>'
        . (null === $provider ? '' : ' ' . rex_escape($provider)) . '</span>';
});
$list->setColumnFormat('createdate', 'custom', static function () use ($list) {
    return rex_formatter::intlDateTime((string) $list->getValue('createdate'), IntlDateFormatter::SHORT);
});
$list->setColumnFormat('last_used', 'custom', static function () use ($list) {
    $lastUsed = $list->getValue('last_used');

    return null === $lastUsed ? '-' : rex_formatter::intlDateTime((string) $lastUsed, IntlDateFormatter::SHORT);
});

$content = $list->get();

$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('auth_methods_caption'));
$fragment->setVar('content', $content, false);
echo $fragment->parse('core/page/section.php');
