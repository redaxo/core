<?php

namespace Redaxo\Core\Backend\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Output at the end of the `head` element of the backend pages.
 *
 * @extends ExtensionPoint<string>
 */
final class BackendPageHead extends ExtensionPoint
{
    public function __construct()
    {
        parent::__construct(self::class, '');
    }
}
