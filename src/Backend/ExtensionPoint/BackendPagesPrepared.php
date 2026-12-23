<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\Backend\Page;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * The backend pages of the core and all addons, before the permissions of the current user are checked.
 *
 * @extends ExtensionPoint<array<string, Page>>
 */
final class BackendPagesPrepared extends ExtensionPoint
{
    /** @param array<string, Page> $pages */
    public function __construct(array $pages)
    {
        parent::__construct(self::class, $pages);
    }
}
