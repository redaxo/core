<?php

namespace Redaxo\Core\Tests\Log;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Core;
use Redaxo\Core\Env;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Log\ErrorReport;
use Redaxo\Core\Log\LogFile;
use Redaxo\Core\Log\Logger;
use Redaxo\Core\Mailer\Mailer;
use Redaxo\Core\Util\Type;
use ReflectionProperty;
use Symfony\Component\Mailer\Transport\NullTransport;

/** @internal */
final class ErrorReportTest extends TestCase
{
    #[DataProvider('provideGetInterval')]
    public function testGetInterval(int $expected, ?string $interval): void
    {
        $orig = Env::get('REX_ERROR_EMAIL_INTERVAL');

        try {
            $_SERVER['REX_ERROR_EMAIL_INTERVAL'] = $interval;
            self::assertSame($expected, ErrorReport::getInterval());
        } finally {
            self::restoreEnv('REX_ERROR_EMAIL_INTERVAL', $orig);
        }
    }

    /** @return list<array{int, ?string}> */
    public static function provideGetInterval(): array
    {
        return [
            [3600, null],
            [3600, ''],
            [0, '0'],
            [900, '900'],
        ];
    }

    #[DataProvider('provideGetIntervalWithInvalidValue')]
    public function testGetIntervalWithInvalidValue(string $interval): void
    {
        $orig = Env::get('REX_ERROR_EMAIL_INTERVAL');

        try {
            $_SERVER['REX_ERROR_EMAIL_INTERVAL'] = $interval;
            $this->expectException(InvalidArgumentException::class);
            ErrorReport::getInterval();
        } finally {
            self::restoreEnv('REX_ERROR_EMAIL_INTERVAL', $orig);
        }
    }

    /** @return list<array{string}> */
    public static function provideGetIntervalWithInvalidValue(): array
    {
        return [
            ['-1'],
            ['15min'],
        ];
    }

    public function testSendThrowsConfigurationErrorOncePerInterval(): void
    {
        $origRecipient = Env::get('REX_ERROR_EMAIL');
        $origInterval = Env::get('REX_ERROR_EMAIL_INTERVAL');
        $origSendTime = Type::nullOrInt(Core::getConfig('error_report_last_send_time'));
        $origErrors = Type::nullOrString(Core::getConfig('error_report_last_errors'));
        $origLog = File::get(Logger::getPath());

        $mailer = new ReflectionProperty(Core::class, 'mailer');

        try {
            $_SERVER['REX_ERROR_EMAIL'] = 'errors@example.org';
            $_SERVER['REX_ERROR_EMAIL_INTERVAL'] = '3600';
            Core::setConfig('error_report_last_send_time', 0);
            Core::setConfig('error_report_last_errors', '');
            LogFile::factory(Logger::getPath())->add(['Error', 'test']);
            $mailer->setValue(null, new Mailer(new NullTransport()));

            $exception = null;
            try {
                ErrorReport::send();
            } catch (LogicException $exception) {
            }

            self::assertNotNull($exception);
            self::assertStringContainsString('no sender', $exception->getMessage());

            // within the interval, must not throw again
            ErrorReport::send();

            self::assertSame('', Core::getConfig('error_report_last_errors'), 'the errors are not marked as sent');
        } finally {
            $mailer->setValue(null, null);
            self::restoreEnv('REX_ERROR_EMAIL', $origRecipient);
            self::restoreEnv('REX_ERROR_EMAIL_INTERVAL', $origInterval);
            self::restoreConfig('error_report_last_send_time', $origSendTime);
            self::restoreConfig('error_report_last_errors', $origErrors);
            if (null === $origLog) {
                File::delete(Logger::getPath());
            } else {
                File::put(Logger::getPath(), $origLog);
            }
        }
    }

    private static function restoreEnv(string $name, ?string $value): void
    {
        if (null === $value) {
            unset($_SERVER[$name]);
        } else {
            $_SERVER[$name] = $value;
        }
    }

    private static function restoreConfig(string $key, int|string|null $value): void
    {
        if (null === $value) {
            Core::removeConfig($key);
        } else {
            Core::setConfig($key, $value);
        }
    }
}
