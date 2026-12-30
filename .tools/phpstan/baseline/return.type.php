<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Get hook for property Redaxo\\Core\\AbstractProject::$projectPath should return non-empty-string but returns string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/AbstractProject.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Get hook for property Redaxo\\Core\\Addon\\Addon::$path should return non-empty-string but returns non-empty-string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Addon/Addon.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Content\\ArticleContentBase::renderContent() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Content/ArticleContentBase.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Database\\Sql::escape() should return non-falsy-string but returns (string|false).',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Database/Sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Database\\Sql::key() should return int<0, max> but returns int.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Database/Sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Filesystem\\File::getOutput() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Filesystem/File.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Security\\WebAuthn::getCreateArgs() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/WebAuthn.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Security\\WebAuthn::getGetArgs() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/WebAuthn.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Translation\\I18n::getLanguage() should return non-empty-string but returns string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Translation/I18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Translation\\I18n::getMsg() should return non-empty-string but returns string.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Translation/I18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Translation\\I18n::translate() should return non-empty-string but returns string.',
    'count' => 3,
    'path' => __DIR__ . '/../../../src/Translation/I18n.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Util\\Formatter::intlDateTime() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Util/Formatter.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Util\\Str::normalizeEncoding() should return string but returns string|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Util/Str.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Method Redaxo\\Core\\Util\\Version::split() should return list<string> but returns list<string>|false.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Util/Version.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Function Redaxo\\Core\\View\\escape() should return string|T of mixed but returns array<mixed, mixed>&T of mixed.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/escape.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Function Redaxo\\Core\\View\\escape() should return string|T of mixed but returns stdClass&T of mixed.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/escape.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
