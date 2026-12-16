<?php

namespace Redaxo\Core\Security\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\User;

/**
 * Dispatched once the user is gone, carries its state before the deletion.
 *
 * @extends ExtensionPoint<null>
 */
final class UserDeleted extends ExtensionPoint
{
    public function __construct(
        public readonly User $user,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
