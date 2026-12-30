<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot use array destructuring on list<array|string>|false.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/core/tests/view_test.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
