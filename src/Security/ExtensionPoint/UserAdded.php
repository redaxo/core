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
        /** The initial password in plain text. */
        #[SensitiveParameter]
        public readonly string $password,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
