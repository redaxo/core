<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 2,
    'path' => __DIR__ . '/../../../boot/frontend.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/layout/bottom.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/layout/top.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 6,
    'path' => __DIR__ . '/../../../pages/login.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 4,
    'path' => __DIR__ . '/../../../pages/mediapool/media.detail.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/mediapool/media.list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 2,
    'path' => __DIR__ . '/../../../pages/mediapool/media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/mediapool/sync.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 2,
    'path' => __DIR__ . '/../../../pages/profile/index.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/structure/content.edit.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 12,
    'path' => __DIR__ . '/../../../pages/structure/content.functions.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/structure/content.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/system/log.mailer_archive.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/user/users.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Backend/Controller.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Backend/Navigation.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 4,
    'path' => __DIR__ . '/../../../src/Content/ArticleContentEditor.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/ErrorHandler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Instantiation of deprecated class Redaxo\\Core\\View\\Fragment:
The fragment system will be removed before the 6.0 release',
    'count' => 2,
    'path' => __DIR__ . '/../../../src/View/View.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
