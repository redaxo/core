<?php

namespace Redaxo\Core\ExtensionPoint;

use Redaxo\Core\Cache;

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
