<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Argument of an invalid type list<string>|false supplied for foreach, only iterables are supported.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/be_style/plugins/customizer/pages/system.customizer.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Argument of an invalid type list<string>|false supplied for foreach, only iterables are supported.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/util/string.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
