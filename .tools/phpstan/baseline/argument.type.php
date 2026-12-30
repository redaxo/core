<?php

declare(strict_types=1);

$ignoreErrors = [];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of static method Redaxo\\Core\\Http\\Response::sendPage() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../boot/backend.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $relPath of static method Redaxo\\Core\\Filesystem\\Path::absolute() expects non-empty-string, string given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../fragments/core/top.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $array of function array_reverse expects array, array<mixed>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/system/log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $filename of function is_file expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/system/log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $filename of function is_readable expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/system/log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 ...$replacements of class Redaxo\\Core\\Translation\\Translatable constructor expects int|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/system/log.external.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $version of static method Redaxo\\Core\\Util\\Version::isUnstable() expects string, bool|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../pages/system/report.html.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $filename of function is_file expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/AbstractProject.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $path of function dirname expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/AbstractProject.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fclose expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Addon/Addon.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $stream of function fgets expects resource, resource|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Addon/Addon.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $messages of method Symfony\\Component\\Console\\Style\\SymfonyStyle::writeln() expects iterable<string>|string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Addon/Command/AddonListCommand.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of method Redaxo\\Core\\Content\\ArticleContentBase::replaceLinks() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Content/ArticleContentBase.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable callable(TInstanceKey): (TInstance|null) expects TInstanceKey of int|list<int|string>|string, int|list<int|string>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Content/StructureElement.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $name of static method Redaxo\\Core\\Database\\Table::get() expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Database/Command/DatabaseDumpSchemaCommand.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $datetime of function strtotime expects string, float|int<min, -1>|int<1, max>|string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Database/Sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $json of function json_decode expects string, bool|float|int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Database/Sql.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function mb_strlen expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/ErrorHandler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $string of function str_pad expects string, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/ErrorHandler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $key of method Whoops\\Handler\\PrettyPageHandler::hideSuperglobalKey() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/ErrorHandler.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $extension of static method Redaxo\\Core\\ExtensionPoint\\Extension::register() expects callable(Redaxo\\Core\\ExtensionPoint\\ExtensionPoint): mixed, array{class-string|Redaxo\\Core\\AbstractProject|Redaxo\\Core\\Addon\\Addon, string}|(Closure(Redaxo\\Core\\ExtensionPoint\\ExtensionPoint): mixed) given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/ExtensionPoint/Extension.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of static method Redaxo\\Core\\Util\\Formatter::bytes() expects int|string, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Filesystem/File.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $mtime of function touch expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Filesystem/File.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $atime of function touch expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Filesystem/File.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $num of class BcMath\\Number constructor expects int|numeric-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Form/Field/Number.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $content of static method Redaxo\\Core\\Http\\Response::sendContent() expects string, string|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Http/Response.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $lastModified of static method Redaxo\\Core\\Http\\Response::sendLastModified() expects int|null, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Http/Response.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of class Redaxo\\Core\\Language\\Language constructor expects int, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Language/Language.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $code of class Redaxo\\Core\\Language\\Language constructor expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Language/Language.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $name of class Redaxo\\Core\\Language\\Language constructor expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Language/Language.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $priority of class Redaxo\\Core\\Language\\Language constructor expects int, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Language/Language.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #5 $status of class Redaxo\\Core\\Language\\Language constructor expects bool, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Language/Language.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $timestamp of class Redaxo\\Core\\Log\\LogEntry constructor expects int, int|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Log/LogEntry.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $id of class Redaxo\\Core\\MediaPool\\Media constructor expects int, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $value of static method Redaxo\\Core\\MediaPool\\FocusPoint::fromString() expects string|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable callable(TInstanceKey): (TInstance|null) expects TInstanceKey of int|list<int|string>|string, int|list<int|string>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #12 $createDate of class Redaxo\\Core\\MediaPool\\Media constructor expects int, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #13 $updateDate of class Redaxo\\Core\\MediaPool\\Media constructor expects int, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #14 $createUser of class Redaxo\\Core\\MediaPool\\Media constructor expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #15 $updateUser of class Redaxo\\Core\\MediaPool\\Media constructor expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $categoryId of class Redaxo\\Core\\MediaPool\\Media constructor expects int|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $fileName of class Redaxo\\Core\\MediaPool\\Media constructor expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #5 $originalFileName of class Redaxo\\Core\\MediaPool\\Media constructor expects string, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #6 $type of class Redaxo\\Core\\MediaPool\\Media constructor expects string|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #7 $size of class Redaxo\\Core\\MediaPool\\Media constructor expects int, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #8 $width of class Redaxo\\Core\\MediaPool\\Media constructor expects int|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #9 $height of class Redaxo\\Core\\MediaPool\\Media constructor expects int|null, int|string|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/Media.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable callable(TInstanceKey): (TInstance|null) expects TInstanceKey of int|list<int|string>|string, int|list<int|string>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/MediaCategory.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $params of method Redaxo\\Core\\Database\\Sql::setQuery() expects array<bool|float|int|string|null>, array<int, array|bool|float|int|string|null> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MediaPool/MediaPoolCache.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $objectOrClass of class ReflectionEnum constructor expects class-string<T of UnitEnum>|T of UnitEnum, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/MetaInfo/MetaField.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $path of class Redaxo\\Core\\Migration\\MigrationFile constructor expects non-empty-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Migration/Migrator.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $hash of static method Redaxo\\Core\\Security\\BackendLogin::passwordNeedsRehash() expects string, float|int<min, -1>|int<1, max>|string|true given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/BackendLogin.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $previousPasswords of method Redaxo\\Core\\Security\\BackendPasswordPolicy::cleanUpPreviousPasswords() expects list<array{string, int}>, array<mixed> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/BackendPasswordPolicy.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $count of method Redaxo\\Core\\Security\\PasswordPolicy::matchesCount() expects int, int<0, max>|false given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Security/PasswordPolicy.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #3 $subject of function str_replace expects array<string>|string, string|false given.',
    'count' => 2,
    'path' => __DIR__ . '/../../../src/Util/Formatter.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $line of method Redaxo\\Core\\Util\\Editor::getUrl() expects int|numeric-string, string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/Util/VarDumper.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #4 $link of class Redaxo\\Core\\View\\Component\\TableColumn constructor expects (Closure(array<string, bool|float|int|string|null>): (string|null))|null, (Closure(array<string, bool|float|int|string|null>): (string|null))|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/DataList.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #5 $rowAttributes of class Redaxo\\Core\\View\\Component\\Table constructor expects (Closure(array<string, bool|float|int|string|null>): Redaxo\\Core\\View\\HtmlAttributes)|null, (Closure(array<string, bool|float|int|string|null>): Redaxo\\Core\\View\\HtmlAttributes)|null given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/DataList.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $array of static method Redaxo\\Core\\View\\HtmlAttributes::normalizeArrayValue() expects array<int|string, bool|string>|list<BackedEnum>, array<int|string, BackedEnum|bool|string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/HtmlAttributes.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $attributes of class Redaxo\\Core\\View\\HtmlAttributes constructor expects array<literal-string, array<int|string, bool|string>|BackedEnum|bool|int|list<BackedEnum>|string|null>, array<literal-string, array<int|string, BackedEnum|bool|string>|BackedEnum|bool|int|string|null> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../src/View/HtmlAttributes.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $array of function array_unique expects an array of values castable to string, array<string, list<string>|string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Backend/Form/PermissionsTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable callable(TInstanceKey): (TInstance|null) expects TInstanceKey of int|list<int|string>|string, int|list<int|string>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Base/InstanceListPoolTraitTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 of callable callable(TInstanceKey): (TInstance|null) expects TInstanceKey of int|list<int|string>|string, int|list<int|string>|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Cache/CacheTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $values of method Redaxo\\Core\\Database\\Sql::in() expects list<int>|list<string>, list<int|string> given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Database/SqlTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #1 $timestamp of class Redaxo\\Core\\Log\\LogEntry constructor expects int, int|false given.',
    'count' => 5,
    'path' => __DIR__ . '/../../../tests/Log/LogFileTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method Redaxo\\Core\\Util\\Formatter::custom() expects array{0: callable(non-empty-array<mixed>): string, 1: array<mixed>}|(callable(string|null): string), \'strtoupper\' given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Util/FormatterTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method Redaxo\\Core\\Util\\Formatter::intlDate() expects 0|1|2|3|string|null, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Util/FormatterTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method Redaxo\\Core\\Util\\Formatter::intlDateTime() expects 0|1|2|3|array{-1|0|1|2|3, -1|0|1|2|3}|string|null, array{int, int}|int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Util/FormatterTest.php',
];
$ignoreErrors[] = [
    'rawMessage' => 'Parameter #2 $format of static method Redaxo\\Core\\Util\\Formatter::intlTime() expects 0|1|2|3|string|null, int|string given.',
    'count' => 1,
    'path' => __DIR__ . '/../../../tests/Util/FormatterTest.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
