<?php

namespace Redaxo\Core\Form\Action;

use Redaxo\Core\Form\InvalidValueException;
use Redaxo\Core\Form\Widget\ActionButton;
use Redaxo\Core\View\Renderable;

use function array_map;
use function array_merge;
use function array_unique;
use function array_values;
use function in_array;
use function is_string;
use function parse_url;
use function strtolower;

use const PHP_URL_SCHEME;

/**
 * Helpers for fields with {@see FieldAction}s.
 *
 * @internal
 */
final class FieldActions
{
    private function __construct() {}

    /**
     * @param list<FieldAction> $actions
     * @return list<ActionButton>
     */
    public static function buttons(array $actions, string $value, bool $disabled): array
    {
        return array_map(static fn (FieldAction $action) => $action->button($value, $disabled), $actions);
    }

    /** @param list<FieldAction> $actions */
    public static function describe(array $actions, string $value): string|Renderable|null
    {
        if ('' === $value) {
            return null;
        }

        foreach ($actions as $action) {
            if (self::handles($action, $value)) {
                return $action->describe($value);
            }
        }

        return null;
    }

    /**
     * Validates the value by the action whose scheme it has.
     *
     * @param list<FieldAction> $actions
     * @throws InvalidValueException
     * @return bool whether an action was responsible for the value
     */
    public static function validate(array $actions, string $value): bool
    {
        foreach ($actions as $action) {
            if (self::handles($action, $value)) {
                $action->validate($value);

                return true;
            }
        }

        return false;
    }

    /**
     * @param list<FieldAction> $actions
     * @return list<lowercase-string>
     */
    public static function schemes(array $actions): array
    {
        return array_values(array_unique(array_merge(...array_map(static fn (FieldAction $action) => $action->schemes(), $actions))));
    }

    private static function handles(FieldAction $action, string $value): bool
    {
        $scheme = parse_url($value, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), $action->schemes(), true);
    }
}
