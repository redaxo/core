<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\View\HtmlAttributes;

/**
 * Attributes of the `body` element of the backend pages.
 *
 * @extends ExtensionPoint<HtmlAttributes>
 */
final class BackendBodyAttributes extends ExtensionPoint
{
    public function __construct(HtmlAttributes $attributes)
    {
        parent::__construct(self::class, $attributes);
    }
}
