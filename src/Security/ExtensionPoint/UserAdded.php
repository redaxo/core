<?php

namespace Redaxo\Core\Security\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\User;
use SensitiveParameter;

/**
 * Dispatched after a user has been created, in the backend or via console.
 *
 * @extends ExtensionPoint<null>
 */
final class UserAdded extends ExtensionPoint
{
    public function __construct(
        public readonly User $user,
        /** The initial password in plain text, `null` if the user has been created without one. */
        #[SensitiveParameter]
        public readonly ?string $password = null,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
