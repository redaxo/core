<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\View\Html;

/**
 * List items (`<li>`) of the meta navigation in the top bar of the backend, e.g. the current user and the logout.
 *
 * @extends ExtensionPoint<list<Html>>
 */
final class BackendMetaNavigation extends ExtensionPoint
{
    /** @param list<Html> $items */
    public function __construct(array $items)
    {
        parent::__construct(self::class, $items);
    }
}
