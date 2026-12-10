<?php

namespace Redaxo\Core\Security\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\User;

/**
 * Dispatched after a user has been edited, in the user management or by the users themselves in their profile.
 *
 * A changed password is reported additionally via `UserPasswordUpdated`.
 *
 * @extends ExtensionPoint<null>
 */
final class UserUpdated extends ExtensionPoint
{
    public function __construct(
        public readonly User $user,
        public readonly User $previous,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
