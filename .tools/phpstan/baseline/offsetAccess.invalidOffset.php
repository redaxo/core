<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Possibly invalid array key type float|int|string|true.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/lib/service_category.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Possibly invalid array key type bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/content_service.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Possibly invalid array key type float|int<min, -1>|int<1, max>|string|true.',
    'count' => 2,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/lib/select_template.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Possibly invalid array key type bool|float|int|string|null.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/structure/plugins/content/pages/modules.modules.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
