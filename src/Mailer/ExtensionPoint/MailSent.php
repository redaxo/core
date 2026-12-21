<?php

namespace Redaxo\Core\Mailer\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\RawMessage;

/**
 * Dispatched after a mail has been handed over to the transport.
 *
 * @extends ExtensionPoint<null>
 */
final class MailSent extends ExtensionPoint
{
    public function __construct(
        /** The message as passed to the mailer, without the detour to `REX_MAILER_RECIPIENTS`. */
        public readonly RawMessage $message,
        public readonly ?Envelope $envelope,
        /** The message as sent by the transport, including the detour and the final envelope. */
        public readonly SentMessage $sentMessage,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
