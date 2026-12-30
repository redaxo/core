<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot use array destructuring on list<array<string, bool>|string>|false.',
    'count' => 3,
    'path' => __DIR__ . '/../../../tests/View/AssetTest.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
