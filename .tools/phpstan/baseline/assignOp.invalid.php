<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation ".=" between array<string>|string and \'.cronjob.sql\' results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/cronjob.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
