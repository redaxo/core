<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Offset \'file\' might not exist on array{function: string, line?: int, file?: string, class?: class-string, type?: \'->\'|\'::\', args?: list<mixed>, object?: object}.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/debug/lib/extensions/sql_debug.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Offset \'line\' might not exist on array{function: string, line?: int, file: string, class?: class-string, type?: \'->\'|\'::\', args?: list<mixed>, object?: object}.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/debug/lib/extensions/sql_debug.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Offset \'line\' might not exist on array{function: string, line?: int, file?: string, class?: class-string, type?: \'->\'|\'::\', args?: list<mixed>, object?: object}.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/addons/debug/lib/extensions/sql_debug.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Offset 0 might not exist on \'\'|non-falsy-string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../redaxo/src/core/lib/autoload.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
