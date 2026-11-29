<?php

namespace Redaxo\Core\Form\Widget;

/**
 * Option of the type switch of an {@see Input}, e.g. "Article" or "Address".
 *
 * With JS, only the buttons of the selected mode are shown, and the input is read-only in modes of a picker; without
 * JS, the switch is hidden and everything stays usable.
 *
 * @internal
 */
final readonly class InputMode
{
    public function __construct(
        public string $key,
        public string $label,
        /** Whether the value is typed in; otherwise it is set by the buttons of the mode. */
        public bool $editable = true,
        /** Prefix the input gets when switching to the mode, e.g. `mailto:`. */
        public ?string $prefix = null,
    ) {}
}
