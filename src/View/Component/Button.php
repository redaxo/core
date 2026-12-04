<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\Backend\Accesskey;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Button, or a link looking like one when a `url` is given.
 *
 * Standalone actions like clearing a cache always show an icon; the buttons concluding a form go without.
 */
final class Button implements Renderable
{
    use RendersView;

    public function __construct(
        public string|Renderable $label,
        public ?string $url = null,
        /** Shown before the label */
        public ?IconName $icon = null,
        public ButtonVariant $variant = ButtonVariant::Secondary,
        public ButtonSize $size = ButtonSize::Regular,
        /** Shows the icon only, the label stays for assistive technology and as tooltip */
        public bool $hiddenLabel = false,
        /** Question confirmed before the action is taken, e.g. before deleting */
        public ?string $confirm = null,
        /** Key of {@see Accesskey::$keys}, e.g. `add` or `save` */
        public ?string $accesskey = null,
        /** Type of a `<button>`: `button`, `submit` or `reset` */
        public string $type = 'button',
        /** Tooltip in place of the label, e.g. explaining what happens after saving */
        public ?string $tooltip = null,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}
}
