<?php

namespace Redaxo\Core\Http\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched before a page is sent to the client, to adjust its content or the response headers.
 *
 * @extends ExtensionPoint<string>
 */
final class ResponseOutputFilter extends ExtensionPoint
{
    public function __construct(string $content)
    {
        parent::__construct(self::class, $content);
    }
}
