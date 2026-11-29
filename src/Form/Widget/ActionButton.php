<?php

namespace Redaxo\Core\Form\Widget;

use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Icon button of a widget, calling a JS action of the surrounding `[data-rex-widget]`, see `widgets.js`.
 *
 * @internal
 */
final class ActionButton implements Renderable
{
    use RendersView;

    /** @param array<string, mixed> $options merged into the options of the widget for this action */
    public function __construct(
        public string $action,
        public string $label,
        public string $icon,
        public array $options = [],
        public bool $disabled = false,
        /** Key of the {@see InputMode} the button belongs to; `null` for all modes. */
        public ?string $mode = null,
    ) {}
}
