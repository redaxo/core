<?php

namespace Redaxo\Core\Tests\Database;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Database\ConnectionConfig;
use Redaxo\Core\Exception\ConfigurationException;

/** @internal */
final class ConnectionConfigTest extends TestCase
{
    /** @var array<mixed> */
    private array $origServer = [];

    #[Override]
    protected function setUp(): void
    {
        $this->origServer = $_SERVER;
    }

    #[Override]
    protected function tearDown(): void
    {
        $_SERVER = $this->origServer;
    }

    #[DataProvider('provideGetWithInvalidUrl')]
    public function testGetWithInvalidUrl(string $url): void
    {
        $_SERVER['DATABASE_URL_2'] = $url;

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('The env var "DATABASE_URL_2"');

        ConnectionConfig::get(2);
    }

    /** @return list<array{string}> */
    public static function provideGetWithInvalidUrl(): array
    {
        return [
            [''],
            ['foo'],
            ['pgsql://localhost/redaxo'],
            ['mysql://localhost'],
        ];
    }
}
