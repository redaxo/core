<?php

namespace Redaxo\Core\Addon\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched after all addons have been booted, before the project is booted.
 *
 * @extends ExtensionPoint<null>
 */
final class AddonsBooted extends ExtensionPoint
{
    public const string NAME = 'PACKAGES_INCLUDED';

    public function __construct()
    {
        parent::__construct(self::NAME, readonly: true);
    }
}
