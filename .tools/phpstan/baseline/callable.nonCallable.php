<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Trying to invoke non-empty-array<int<0, max>, object|string>|(callable(rex_category, int, array<int|string, int|list<string>|string>, array<int|string, int|list<string>|string>, string): bool)|string but it might not be a callable.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/lib/navigation.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Trying to invoke array{0: class-string|object, 1: non-falsy-string}|(callable(rex_list): string) but it might not be a callable.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/list.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
