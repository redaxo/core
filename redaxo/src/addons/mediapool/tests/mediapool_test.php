<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_mediapool_test extends TestCase
{
    #[DataProvider('provideIsAllowedExtension')]
    public function testIsAllowedExtension(bool $expected, string $filename, array $args = []): void
    {
        self::assertSame($expected, rex_mediapool::isAllowedExtension($filename, $args));
    }

    /** @return list<array{0: bool, 1: string, 2?: array{types: string}}> */
    public static function provideIsAllowedExtension(): array
    {
        return [
            [false, 'foo.bar.php'],
            [false, 'foo.bar.php5'],
            [false, 'foo.bar.php71'],
            [false, 'foo.bar.php_71'],
            [false, 'foo.bar.jsp'],
            [false, '.htaccess'],
            [false, '.htpasswd'],
            [false, 'foo.js.txt'],
            [false, 'foo.js.any.txt'],
            [false, 'shell.php.any.jpg'],
            [false, 'shell.PHP.any.JPG'],
            [false, 'shell.phtml.any.jpg'],
            [true, 'js_datei.txt'],
            [true, 'foo.json'],
            [true, 'foo.any.json'],
            [true, 'php_logo.jpg'],
            [true, 'php_logo.any.jpg'],
            [true, 'foo.bar.png', ['types' => 'jpg,png,gif']],
            [false, 'foo.bar.txt', ['types' => 'jpg,png,gif']],
            [false, 'foo.bar.php', ['types' => 'jpg,png,gif,php']],
        ];
    }

    #[DataProvider('provideIsAllowedMimeType')]
    public function testIsAllowedMimeType(bool $expected, string $path, ?string $filename = null): void
    {
        $allowedMimeTypes = rex_mediapool::getAllowedMimeTypes();

        rex_mediapool::setAllowedMimeTypes([
            'md' => ['text/markdown'],
        ]);

        self::assertSame($expected, rex_mediapool::isAllowedMimeType($path, $filename));

        rex_mediapool::setAllowedMimeTypes($allowedMimeTypes);
    }

    /** @return list<array{0: bool, 1: string, 2?: string}> */
    public static function provideIsAllowedMimeType(): array
    {
        return [
            [false, __FILE__],
            [false, __FILE__, 'foo.md'],
            [true, __DIR__ . '/../CHANGELOG.md'],
            [false, __DIR__ . '/../CHANGELOG.md', 'foo.txt'],
        ];
    }

    #[DataProvider('provideFilename')]
    public function testFilename(string $expected, string $filename): void
    {
        self::assertSame($expected, rex_mediapool::filename($filename, false));
    }

    /** @return array<string, array{string, string}> */
    public static function provideFilename(): array
    {
        return [
            'umlaut' => ['test_mueller.jpg', 'Test Müller.jpg'],
            'invalid utf-8' => ['test_m_ller.jpg', "Test M\xfcller.jpg"],
            'non-latin characters' => ['_.jpg', '日本.jpg'],
            'non-latin characters without extension' => ['_.txt', '日本'],
            'blocked extension' => ['test_php.txt', 'test.php'],
            'blocked extension without base name' => ['__php.txt', '.php'],
            'blocked extension with non-latin characters' => ['__php.txt', '日本.php'],
            'blocked double extension with non-latin characters' => ['_.php_jpg.txt', '日本.php.jpg'],
            'htaccess' => ['__htaccess.txt', '.htaccess'],
        ];
    }
}
