<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched once the current backend page is determined and the pages the current user isn't permitted to see are
 * removed, before API functions are handled and the page is included.
 *
 * @extends ExtensionPoint<null>
 */
final class BackendPageChecked extends ExtensionPoint
{
    public function __construct(
        /** The current page, e.g. `structure`, empty if there is none */
        public readonly string $page,
    ) {
        parent::__construct(self::class, null, readonly: true);
    }
}
