<?php

namespace Redaxo\Core\Http\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched after a page has been sent and the connection to the client has been closed, for work the client
 * doesn't have to wait for. The session is closed already.
 *
 * @extends ExtensionPoint<string>
 */
final class ResponseShutdown extends ExtensionPoint
{
    /** @param string $content The content as sent to the client */
    public function __construct(string $content)
    {
        parent::__construct(self::class, $content, readonly: true);
    }
}
