<?php

use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_editor_test extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        unset($_COOKIE['editor'], $_COOKIE['editor_basepath']);
    }

    public function testCookies(): void
    {
        $_COOKIE['editor'] = rex_editor::EDITOR_VSCODE;
        $_COOKIE['editor_basepath'] = '/foo/';

        $editor = rex_editor::factory();
        self::assertSame(rex_editor::EDITOR_VSCODE, $editor->getName());
        self::assertSame('/foo' . DIRECTORY_SEPARATOR, $editor->getBasepath());
    }

    public function testNonStringCookiesAreIgnored(): void
    {
        $editor = rex_editor::factory();
        $name = $editor->getName();
        $basepath = $editor->getBasepath();

        $_COOKIE['editor'] = [rex_editor::EDITOR_VSCODE];
        $_COOKIE['editor_basepath'] = ['/foo/'];

        self::assertSame($name, $editor->getName());
        self::assertSame($basepath, $editor->getBasepath());
    }
}
