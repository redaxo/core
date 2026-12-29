<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Static property rex_install_packages::$addPackages (array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>|null) does not accept array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/packages.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Static property rex_install_packages::$updatePackages (array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>|null) does not accept array<string, array{name: string, author: string, shortdescription: string, description: string, website: string, counter: int, created: string, updated: string, ...}>.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/install/lib/packages.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
