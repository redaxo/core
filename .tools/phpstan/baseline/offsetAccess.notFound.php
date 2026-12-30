<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Offset 0 might not exist on array{0?: Redaxo\\Core\\View\\Component\\TableColumn<mixed>, 1: int}.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/Component/Table.view.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
