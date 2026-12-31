<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot access offset \'version\' on array{version: string, description: string, path: string, checksum: string, counter: int, created: string, updated: string}|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/command/list.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot access offset \'created\' on array{version: string, description: string, path: string, checksum: string, counter: int, created: string, updated: string}|false.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/pages/packages.add.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot access offset \'navigation\' on array{navigation: list<array<string, mixed>>, headline: array{title: string}}|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/content.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot access offset 1 on array{}|Countable.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/templates.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
