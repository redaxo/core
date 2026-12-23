<?php

namespace Redaxo\Core\Security\ExtensionPoint;

use Redaxo\Core\Addon\ExtensionPoint\AddonsBooted;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\Login;

/**
 * Dispatched after the session id has been regenerated.
 *
 * It is dispatched twice if the session is regenerated before the addons are booted: directly and again on
 * {@see AddonsBooted}.
 *
 * @extends ExtensionPoint<null>
 */
final class SessionRegenerated extends ExtensionPoint
{
    /** @param class-string<Login> $loginClass The login class that regenerated the session */
    public function __construct(
        public readonly string $previousId,
        public readonly string $newId,
        public readonly string $loginClass,
    ) {
        parent::__construct(self::class, readonly: true);
    }
}
