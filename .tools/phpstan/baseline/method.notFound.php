<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method Redaxo\\Core\\Database\\Sql|Redaxo\\Core\\Security\\User::getIntValue().',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Content/HistoryLogin.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method Redaxo\\Core\\Database\\Sql|Redaxo\\Core\\Security\\User::getNullableStringValue().',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Content/HistoryLogin.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method object::getValue().',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MetaInfo/MetaSchema.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method object::hasValue().',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MetaInfo/MetaSchema.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method Redaxo\\Core\\Database\\Sql|Redaxo\\Core\\Security\\User::getIntValue().',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/Login.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Call to an undefined method Redaxo\\Core\\Database\\Sql|Redaxo\\Core\\Security\\User::getNullableStringValue().',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/Login.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
