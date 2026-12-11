<?php

namespace Redaxo\Core\Security\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\User;
use SensitiveParameter;

/**
 * Dispatched after a user has been edited, in the user management, in the own profile or via console.
 *
 * @extends ExtensionPoint<null>
 */
final class UserUpdated extends ExtensionPoint
{
    public function __construct(
        public readonly User $user,
        public readonly User $previous,
        /** The new password in plain text, `null` if unchanged or removed (`$user->password` tells them apart). */
        #[SensitiveParameter]
        public readonly ?string $password = null,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
