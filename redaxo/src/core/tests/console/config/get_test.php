<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** @internal */
final class rex_command_config_get_test extends TestCase
{
    #[DataProvider('dataKeyFound')]
    public function testKeyFound(string $expectedValue, string $key): void
    {
        $commandTester = new CommandTester(new rex_command_config_get());
        $commandTester->execute([
            'config-key' => $key,
        ]);
        self::assertSame($expectedValue, $commandTester->getDisplay(true));
        self::assertSame(0, $commandTester->getStatusCode());
    }

    /** @return list<array{string, string}> */
    public static function dataKeyFound(): array
    {
        return [
            ["false\n", 'setup'],
            ["\"root\"\n", 'db.1.login'],
        ];
    }

    public function testKeyNotFound(): void
    {
        $commandTester = new CommandTester(new rex_command_config_get());
        $commandTester->execute([
            'config-key' => 'foo.bar',
        ]);
        self::assertSame(1, $commandTester->getStatusCode());
    }

    public function testOctal(): void
    {
        $commandTester = new CommandTester(new rex_command_config_get());
        $commandTester->execute([
            'config-key' => 'fileperm',
            '--type' => 'octal',
        ]);
        self::assertSame(decoct(rex::getFilePerm()) . "\n", $commandTester->getDisplay(true));
        self::assertSame(0, $commandTester->getStatusCode());
    }

    #[DataProvider('provideOctalNotNumeric')]
    public function testOctalNotNumeric(string $key): void
    {
        $commandTester = new CommandTester(new rex_command_config_get());
        $commandTester->execute([
            'config-key' => $key,
            '--type' => 'octal',
        ]);
        self::assertSame(1, $commandTester->getStatusCode());
    }

    /** @return iterable<string, array{string}> */
    public static function provideOctalNotNumeric(): iterable
    {
        yield 'array' => ['db'];
        yield 'string' => ['db.1.login'];
    }

    public function testPackageKeyFound(): void
    {
        $commandTester = new CommandTester(new rex_command_config_get());
        $commandTester->execute([
            'config-key' => 'author',
            '--package' => 'backup', ],
        );
        self::assertSame("\"Jan Kristinus, Markus Staab\"\n", $commandTester->getDisplay(true));
        self::assertSame(0, $commandTester->getStatusCode());
    }
}
