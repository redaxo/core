<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_cronjob_form_interval_element::$intervalElements (array) does not accept array<string, list<int>|string>|int|list<string>|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/form.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_form_element::$value (int|string|null) does not accept string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/cronjob/lib/form.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_install_package_download::$addonkey (non-empty-string) does not accept string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/package/package_download.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Static property rex_install_packages::$addPackages (array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>|null) does not accept array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/packages.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Static property rex_install_packages::$updatePackages (array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>|null) does not accept array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/packages.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_managed_media::$image (array{width: int|null, height: int|null, src?: GdImage, ...<string, mixed>}) does not accept array{width: int|null, height: int|null, src: GdImage|false, ...<string, mixed>}.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/addons/media_manager/lib/managed_media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_input<T>::$value (T) does not accept int|string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/input.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_template_select::$templates (array<int, string>|null) does not accept array<int|string, string>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/select_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_form_element::$value (int|string|null) does not accept int|list<string>|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/container.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_list::$columnNames (list<string>) does not accept array<int<0, max>, string>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_list::$rowAttributes (array<string, int|string>|(callable(rex_list): string)) does not accept array<0|1|string, int|object|string>|(callable(rex_list): string).',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_sql::$lastInsertId (numeric-string) does not accept string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/sql/sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_log_file::$buffer (string) does not accept string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/log_file.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_socket::$stream (resource) does not accept resource|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/socket/socket.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property rex_command_config_set_test::$initialConfig (string) does not accept string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/console/config/set_test.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
