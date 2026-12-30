<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Trying to invoke array{class-string, \'clearInstanceListPo…\'|\'clearInstancePool\'} but it might not be a callable.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Cache/Cache.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
