<?php

namespace Redaxo\Core\Security\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\User;
use SensitiveParameter;

/**
 * Dispatched after the password of an existing user has been changed, in the profile, the user management or via console.
 *
 * @extends ExtensionPoint<null>
 */
final class UserPasswordUpdated extends ExtensionPoint
{
    public function __construct(
        public readonly User $user,
        /** The new password in plain text. */
        #[SensitiveParameter]
        public readonly string $password,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
