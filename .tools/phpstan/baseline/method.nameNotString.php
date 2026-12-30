<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Method name for object must be a string, but object|string was given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/lib/navigation.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
