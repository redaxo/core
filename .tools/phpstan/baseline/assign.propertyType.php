<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Property Redaxo\\Core\\AbstractProject::$projectPath (non-empty-string) does not accept string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/AbstractProject.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property Redaxo\\Core\\Addon\\Addon::$path (non-empty-string) does not accept non-empty-string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Addon/Addon.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Property Redaxo\\Core\\Log\\LogFile::$buffer (string) does not accept string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Log/LogFile.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
