<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "." between array<string>|string and \'.cronjob.sql\' results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/cronjob.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "." between array<string>|string and \'_\' results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/cronjob.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "." between non-falsy-string and array<string>|string results in an error.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/addons/backup/lib/cronjob.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "+" between bool|float|int|string|null and 1 results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "-" between bool|float|int|string|null and 1 results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "&" between bool|float|int|string|null and 1|2|4 results in an error.',
    'count' => 3,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.actions.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Binary operation "+" between bool|float|int|string|null and 1 results in an error.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/form/elements/prio.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
