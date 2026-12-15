<?php

namespace Redaxo\Core\Mailer\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\RawMessage;

/**
 * Dispatched before a mail is sent, the message can still be modified.
 *
 * The detour to `REX_MAILER_RECIPIENTS` is applied afterwards, so listeners can't bypass it.
 *
 * @extends ExtensionPoint<null>
 */
final class MailSending extends ExtensionPoint
{
    public function __construct(
        public readonly RawMessage $message,
        public readonly ?Envelope $envelope,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
