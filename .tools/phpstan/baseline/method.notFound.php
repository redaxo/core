<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method object::getAttribute().',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/control.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
