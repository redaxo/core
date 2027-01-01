<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Obsolete entry for testing the workflow.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/compressor.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_cronjob_form_interval_element::getSaveValue() should return int|string|null but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/form.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_cronjob_manager_sql::getName() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/manager_sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_install_packages::getAddPackages() should return array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}> but returns array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/packages.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_managed_media::getImageSource() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/managed_media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_metainfo_handler::getSaveValue() should return int|string|null but returns int|string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/handler/handler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_action::getLink() should return string|null but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_action::getLinkList() should return string|null but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_action::getMedia() should return string|null but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_action::getMediaList() should return string|null but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_action::getValue() should return string|null but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_action.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_content_base::getArticle() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_content_base.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_article_content_base::getStreamOutput() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/article_content_base.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_template_select::getTemplates() should return array<int, string> but returns array<int|string, string>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/select_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Function rex_escape() should return string|T of mixed but returns array<mixed, mixed>&T of mixed.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/functions/function_rex_escape.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Function rex_escape() should return string|T of mixed but returns stdClass&T of mixed.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/functions/function_rex_escape.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_form_container_element::getSaveValue() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/container.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_form_element::formatClass() should return string but returns int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/element.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_login::getCookieParams() should return array{lifetime: int|null, path: string|null, domain: string|null, secure: bool|null, httponly: bool|null, samesite: string|null} but returns array{lifetime: mixed, path: mixed, domain: mixed, secure: mixed, httponly: mixed, samesite: mixed, ...<mixed>}.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/login.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_user::getEmail() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_user::getLanguage() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_user::getLogin() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_user::getName() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_user::getStartPage() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_user::getValue() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/user.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_webauthn::getCreateArgs() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/webauthn.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_webauthn::getGetArgs() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/login/webauthn.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_package_manager::readPackageFolder() should return list<non-empty-string> but returns list<string>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/packages/manager.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_package::splitId() should return array{string, string|null} but returns non-empty-list<string|null>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/packages/package.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_response::sendGzip() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/response.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex::getPackageOrder() should return list<non-empty-string> but returns array.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/rex.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex::getVersionHash() should return non-empty-string|false but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/rex.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_sql::escape() should return non-falsy-string but returns (string|false).',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_sql::showCreateTable() should return string but returns bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_file::getOutput() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_formatter::intlDateTime() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/formatter.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_formatter::strftime() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/formatter.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_i18n::getLanguage() should return non-empty-string but returns string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/i18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_i18n::getMsg() should return non-empty-string but returns string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/i18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_i18n::translate() should return non-empty-string but returns string.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/i18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_socket::factory() should return static(rex_socket) but returns rex_socket_proxy.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_string::normalizeEncoding() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/string.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_version::gitHash() should return string|null but returns string|false|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/version.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_version::split() should return list<string> but returns list<string>|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/version.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
