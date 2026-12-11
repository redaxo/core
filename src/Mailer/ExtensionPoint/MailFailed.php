<?php

namespace Redaxo\Core\Mailer\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\RawMessage;

/**
 * Dispatched if the transport failed to send a mail, the exception is rethrown afterwards.
 *
 * @extends ExtensionPoint<null>
 */
final class MailFailed extends ExtensionPoint
{
    public function __construct(
        /** The message as passed to the mailer, without the detour to `REX_MAILER_RECIPIENTS`. */
        public readonly RawMessage $message,
        public readonly ?Envelope $envelope,
        public readonly TransportExceptionInterface $exception,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
