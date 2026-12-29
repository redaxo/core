<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'PHPDoc tag @var for variable $class contains generic class rex_input but does not specify its types: T',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/metainfo/lib/input.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method rex_package_manager::setFactoryClass() has parameter $subclass with generic class rex_package_manager but does not specify its types: T',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/packages/manager.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
