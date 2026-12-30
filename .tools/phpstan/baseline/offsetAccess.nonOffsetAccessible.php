<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Cannot access offset \'navigation\' on array{navigation: list<array<string, mixed>>, headline: array{title: string}}|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/structure/content.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
