<?php

namespace Redaxo\Core\Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Security\CompromisedPasswords;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/** @internal */
final class CompromisedPasswordsTest extends TestCase
{
    #[DataProvider('provideContains')]
    public function testContains(bool $expected, string $body): void
    {
        $response = new MockResponse($body);

        self::assertSame($expected, new CompromisedPasswords(new MockHttpClient($response))->contains('password'));
        self::assertSame('https://api.pwnedpasswords.com/range/5BAA6', $response->getRequestUrl());
    }

    /** @return iterable<string, array{bool, string}> */
    public static function provideContains(): iterable
    {
        $other = '003D68EB55068C33ACE09247EE4C639306B:3';
        $suffix = '1E4C9B93F3F0682250B6CF8331B7EE68FD8';

        yield 'compromised' => [true, "$other\r\n$suffix:52373976\r\n"];
        yield 'not listed' => [false, "$other\r\n"];
        yield 'padding entry' => [false, "$other\r\n$suffix:0\r\n"];
    }
}
