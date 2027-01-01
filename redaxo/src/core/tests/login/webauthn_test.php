<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @internal */
final class rex_webauthn_test extends TestCase
{
    #[DataProvider('provideFormatAaguid')]
    public function testFormatAaguid(?string $expected, string $binary): void
    {
        self::assertSame($expected, rex_webauthn::formatAaguid($binary));
    }

    /** @return iterable<int, array{?string, string}> */
    public static function provideFormatAaguid(): iterable
    {
        yield ['bada5566-a7aa-401f-bd96-45619a55120d', "\xba\xda\x55\x66\xa7\xaa\x40\x1f\xbd\x96\x45\x61\x9a\x55\x12\x0d"];
        yield [null, str_repeat("\0", 16)];
    }

    #[DataProvider('provideGetProviderName')]
    public function testGetProviderName(?string $expected, string $aaguid): void
    {
        self::assertSame($expected, rex_webauthn::getProviderName($aaguid));
    }

    /** @return iterable<int, array{?string, string}> */
    public static function provideGetProviderName(): iterable
    {
        yield ['1Password', 'bada5566-a7aa-401f-bd96-45619a55120d'];
        yield [null, '01020304-0506-0708-0102-030405060708'];
    }
}
