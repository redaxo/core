<?php

namespace Redaxo\Core\Tests\Mailer;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Exception\ConfigurationException;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Mailer\ExtensionPoint\MailFailed;
use Redaxo\Core\Mailer\ExtensionPoint\MailSending;
use Redaxo\Core\Mailer\ExtensionPoint\MailSent;
use Redaxo\Core\Mailer\Mailer;
use Redaxo\Core\Mailer\MailLogMode;
use Redaxo\Core\Util\Type;
use ReflectionProperty;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/** @internal */
final class MailerTest extends TestCase
{
    private const array ENV_VARS = ['MAILER_DSN', 'REX_MAILER_FROM', 'REX_MAILER_RECIPIENTS', 'REX_MAILER_LOG', 'REX_MAILER_ARCHIVE'];

    /** @var array<mixed> */
    private array $origServer = [];

    /** @var array<mixed> */
    private array $origEnv = [];

    /** @var array<mixed> */
    private array $origExtensions = [];

    #[Override]
    protected function setUp(): void
    {
        $this->origServer = $_SERVER;
        $this->origEnv = $_ENV;
        $this->origExtensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());

        foreach (self::ENV_VARS as $name) {
            unset($_SERVER[$name], $_ENV[$name]);
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        $_SERVER = $this->origServer;
        $_ENV = $this->origEnv;
        new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $this->origExtensions);
    }

    public function testFromEnv(): void
    {
        $_SERVER['MAILER_DSN'] = 'null://null';
        $_SERVER['REX_MAILER_FROM'] = 'REDAXO <from@example.org>';
        $_SERVER['REX_MAILER_RECIPIENTS'] = 'test1@example.org, Test <test2@example.org>';
        $_SERVER['REX_MAILER_LOG'] = 'all';
        $_SERVER['REX_MAILER_ARCHIVE'] = '1';

        $mailer = Mailer::fromEnv();

        self::assertSame('null://', (string) $mailer->transport);
        self::assertEquals(new Address('from@example.org', 'REDAXO'), $mailer->defaultFrom);
        self::assertEquals([new Address('test1@example.org'), new Address('test2@example.org', 'Test')], $mailer->detourRecipients);
        self::assertSame(MailLogMode::All, $mailer->logMode);
        self::assertTrue($mailer->archive);
    }

    public function testFromEnvDefaults(): void
    {
        $_SERVER['MAILER_DSN'] = 'null://null';

        $mailer = Mailer::fromEnv();

        self::assertNull($mailer->defaultFrom);
        self::assertSame([], $mailer->detourRecipients);
        self::assertSame(MailLogMode::Errors, $mailer->logMode);
        self::assertFalse($mailer->archive);
    }

    public function testFromEnvIgnoresEmptyRecipients(): void
    {
        $_SERVER['MAILER_DSN'] = 'null://null';
        $_SERVER['REX_MAILER_RECIPIENTS'] = 'test1@example.org,, test2@example.org, ';

        self::assertEquals(
            [new Address('test1@example.org'), new Address('test2@example.org')],
            Mailer::fromEnv()->detourRecipients,
        );
    }

    public function testFromEnvWithoutDsn(): void
    {
        $this->expectExceptionMessageIsOrContains('The env var "MAILER_DSN" is missing or empty');

        Mailer::fromEnv();
    }

    #[DataProvider('provideFromEnvWithInvalidValue')]
    public function testFromEnvWithInvalidValue(string $name, string $value): void
    {
        $_SERVER['MAILER_DSN'] = 'null://null';
        $_SERVER[$name] = $value;

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessageIsOrContains('The env var "' . $name . '"');

        Mailer::fromEnv();
    }

    /** @return list<array{string, string}> */
    public static function provideFromEnvWithInvalidValue(): array
    {
        return [
            ['MAILER_DSN', 'foo'],
            ['MAILER_DSN', 'foo://bar'],
            ['REX_MAILER_FROM', 'foo'],
            ['REX_MAILER_RECIPIENTS', 'test@example.org, foo'],
            ['REX_MAILER_RECIPIENTS', ','],
            ['REX_MAILER_RECIPIENTS', ' '],
            ['REX_MAILER_LOG', 'errors_only'],
        ];
    }

    public function testSendAddsDefaultFrom(): void
    {
        $transport = new RecordingTransport();
        $mailer = new Mailer($transport, defaultFrom: new Address('from@example.org'), logMode: MailLogMode::None);

        $mailer->send(self::createEmail());
        self::assertEquals([new Address('from@example.org')], self::getSentEmail($transport)->getFrom());

        $mailer->send(self::createEmail()->from('custom@example.org'));
        self::assertEquals([new Address('custom@example.org')], self::getSentEmail($transport)->getFrom());
    }

    public function testSendWithoutDetour(): void
    {
        $transport = new RecordingTransport();
        $mailer = new Mailer($transport, logMode: MailLogMode::None);

        $mailer->send(self::createEmail()->from('from@example.org')->cc('cc@example.org'));

        self::assertEquals([new Address('to@example.org'), new Address('cc@example.org')], $transport->sent?->getEnvelope()->getRecipients());
    }

    public function testSendWithDetour(): void
    {
        $transport = new RecordingTransport();
        $detour = [new Address('test@example.org')];
        $mailer = new Mailer($transport, defaultFrom: new Address('from@example.org'), detourRecipients: $detour, logMode: MailLogMode::None);

        $email = self::createEmail()->cc('cc@example.org')->bcc('bcc@example.org');
        $mailer->send($email);

        self::assertEquals($detour, $transport->sent?->getEnvelope()->getRecipients());

        $sentEmail = self::getSentEmail($transport);
        self::assertEquals([new Address('to@example.org')], $sentEmail->getTo());
        self::assertSame([], $sentEmail->getCc());
        self::assertSame([], $sentEmail->getBcc());
        self::assertSame('cc@example.org', $sentEmail->getHeaders()->get('X-Original-Cc')?->getBodyAsString());
        self::assertSame('bcc@example.org', $sentEmail->getHeaders()->get('X-Original-Bcc')?->getBodyAsString());

        // the passed message itself is left unchanged
        self::assertEquals([new Address('cc@example.org')], $email->getCc());
    }

    public function testSendRethrowsTransportException(): void
    {
        $transport = new RecordingTransport(fail: true);
        $mailer = new Mailer($transport, defaultFrom: new Address('from@example.org'), logMode: MailLogMode::None);

        $this->expectException(TransportException::class);

        $mailer->send(self::createEmail());
    }

    public function testSendWithoutSender(): void
    {
        $transport = new RecordingTransport();
        $mailer = new Mailer($transport, logMode: MailLogMode::None);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('REX_MAILER_FROM');

        try {
            $mailer->send(self::createEmail());
        } finally {
            self::assertNull($transport->sent);
        }
    }

    public function testSendDispatchesExtensionPoints(): void
    {
        $transport = new RecordingTransport();
        $detour = [new Address('test@example.org')];
        $mailer = new Mailer($transport, defaultFrom: new Address('from@example.org'), detourRecipients: $detour, logMode: MailLogMode::None);

        $email = self::createEmail();
        $envelope = new Envelope(new Address('from@example.org'), [new Address('to@example.org')]);

        $sending = null;
        Extension::register(MailSending::class, static function (MailSending $ep) use (&$sending): void {
            $sending = $ep;
            self::assertInstanceOf(Email::class, $ep->message);
            $ep->message->getHeaders()->addTextHeader('X-Test', 'modified');
        });
        $sent = null;
        Extension::register(MailSent::class, static function (MailSent $ep) use (&$sent): void {
            $sent = $ep;
        });

        $mailer->send($email, $envelope);

        self::assertInstanceOf(MailSending::class, $sending);
        self::assertSame($email, $sending->message);
        self::assertSame($envelope, $sending->envelope);

        self::assertSame('modified', self::getSentEmail($transport)->getHeaders()->get('X-Test')?->getBodyAsString());

        self::assertInstanceOf(MailSent::class, $sent);
        self::assertSame($email, $sent->message);
        self::assertSame($envelope, $sent->envelope);
        self::assertSame($transport->sent, $sent->sentMessage);
        self::assertEquals($detour, $sent->sentMessage->getEnvelope()->getRecipients());
    }

    public function testSendDispatchesFailedExtensionPoint(): void
    {
        $transport = new RecordingTransport(fail: true);
        $mailer = new Mailer($transport, defaultFrom: new Address('from@example.org'), detourRecipients: [new Address('test@example.org')], logMode: MailLogMode::None);

        $email = self::createEmail();
        $envelope = new Envelope(new Address('from@example.org'), [new Address('to@example.org')]);

        $failed = null;
        Extension::register(MailFailed::class, static function (MailFailed $ep) use (&$failed): void {
            $failed = $ep;
        });
        Extension::register(MailSent::class, static fn () => self::fail('MailSent must not be dispatched'));

        try {
            $mailer->send($email, $envelope);
            self::fail('Expected a TransportException');
        } catch (TransportException $exception) {
            self::assertInstanceOf(MailFailed::class, $failed);
            self::assertSame($email, $failed->message);
            self::assertSame($envelope, $failed->envelope);
            self::assertSame($exception, $failed->exception);
        }
    }

    private static function createEmail(): Email
    {
        return new Email()->to('to@example.org')->subject('Test')->text('Test');
    }

    private static function getSentEmail(RecordingTransport $transport): Email
    {
        $message = $transport->sent?->getOriginalMessage();
        self::assertInstanceOf(Email::class, $message);

        return $message;
    }
}

/** @internal */
final class RecordingTransport extends AbstractTransport
{
    public ?SentMessage $sent = null;

    public function __construct(
        private readonly bool $fail = false,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function doSend(SentMessage $message): void
    {
        if ($this->fail) {
            throw new TransportException('Sending failed');
        }

        $this->sent = $message;
    }

    #[Override]
    public function __toString(): string
    {
        return 'recording://';
    }
}
