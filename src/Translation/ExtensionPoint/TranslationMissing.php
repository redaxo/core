<?php

namespace Redaxo\Core\Translation\ExtensionPoint;

use Redaxo\Core\ExtensionPoint\ExtensionPoint;

/**
 * Dispatched if a translation key is missing in the requested locale. Extensions may return a message, otherwise the
 * fallback locales are tried.
 *
 * @extends ExtensionPoint<non-empty-string>
 */
final class TranslationMissing extends ExtensionPoint
{
    /**
     * @param non-empty-string $fallback Placeholder that is used if no extension and no fallback locale provides a message
     * @param list<string|int> $replacements
     */
    public function __construct(
        string $fallback,
        public readonly string $key,
        public readonly string $locale,
        public readonly array $replacements,
    ) {
        parent::__construct(self::class, $fallback);
    }
}
