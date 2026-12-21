<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\Backend\Navigation;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Main navigation of the backend, containing the main pages the current user is permitted to see.
 *
 * @extends ExtensionPoint<Navigation>
 */
final class BackendMainNavigation extends ExtensionPoint
{
    public function __construct(Navigation $navigation)
    {
        parent::__construct(self::class, $navigation);
    }
}
