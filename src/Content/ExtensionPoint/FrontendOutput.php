<?php

namespace Redaxo\Core\Content\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched in the frontend instead of rendering the current article, if it has any extensions.
 * The extensions take over the whole response.
 *
 * @extends ExtensionPoint<string>
 */
final class FrontendOutput extends ExtensionPoint
{
    /** @param string $content Output that has been echoed by the addons and the project during boot */
    public function __construct(string $content)
    {
        parent::__construct(self::class, $content, readonly: true);
    }
}
