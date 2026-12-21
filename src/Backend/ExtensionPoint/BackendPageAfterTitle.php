<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Output below the header of a backend page, e.g. for messages shown on every page.
 *
 * @extends ExtensionPoint<string>
 */
final class BackendPageAfterTitle extends ExtensionPoint
{
    public function __construct()
    {
        parent::__construct(self::class, '');
    }
}
