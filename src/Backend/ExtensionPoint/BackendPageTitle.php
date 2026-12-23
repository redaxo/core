<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Title (HTML) in the header of a backend page.
 *
 * @extends ExtensionPoint<string>
 */
final class BackendPageTitle extends ExtensionPoint
{
    public function __construct(string $title)
    {
        parent::__construct(self::class, $title);
    }
}
