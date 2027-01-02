<?php

namespace Redaxo\Core\Content\Exception;

use Redaxo\Core\Content\Module;
use Redaxo\Core\Exception\Exception;

use function implode;
use function sprintf;

/** Thrown when a slice should be saved with values its module does not accept. */
final class InvalidModuleValuesException extends \Exception implements Exception
{
    /** @internal */
    public function __construct(
        public readonly string $moduleKey,
        /** @var array<string, string> messages keyed by storage key, for nested values by their path (e.g. `slides.0.title`) */
        public readonly array $fieldErrors,
        /** Message of {@see Module::validate()}, which is called only if all fields are valid. */
        public readonly ?string $moduleError = null,
    ) {
        $messages = null === $moduleError ? [] : [$moduleError];
        foreach ($fieldErrors as $path => $message) {
            $messages[] = $path . ': ' . $message;
        }

        parent::__construct(sprintf('Invalid values for module "%s": %s', $moduleKey, implode(' ', $messages)));
    }
}
