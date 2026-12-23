<?php

namespace Redaxo\Core\Cache\ExtensionPoint;

use Redaxo\Core\Cache\Cache;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched after the cache has been deleted via {@see Cache::delete()}.
 *
 * @extends ExtensionPoint<string>
 */
final class CacheDeleted extends ExtensionPoint
{
    /** @param string $message Success message shown to the user, extensions may extend it */
    public function __construct(string $message)
    {
        parent::__construct(self::class, $message);
    }
}
