<?php

namespace Redaxo\Core\Util\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched to build the url that opens a file in the configured editor.
 *
 * @extends ExtensionPoint<string|null>
 */
final class EditorUrl extends ExtensionPoint
{
    /** @param string|null $url Url for the configured editor, `null` if none is configured or the path isn't local */
    public function __construct(
        ?string $url,
        /** The file path, already mapped to the editor base path if one is configured */
        public readonly string $file,
        public readonly int $line,
    ) {
        parent::__construct(self::class, $url);
    }
}
