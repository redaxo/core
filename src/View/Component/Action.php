<?php

namespace Redaxo\Core\View\Component;

use Override;
use Redaxo\Core\View\HasView;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;

/**
 * Small tool acting on an object, e.g. editing a table row or deleting a slice; part of {@see Actions}.
 *
 * A link when a `url` is given, otherwise a `<button>`, e.g. with a `data-*` hook for a script.
 */
final class Action implements Renderable
{
    use HasView;

    public function __construct(
        public string|Renderable $label,
        public ?string $url = null,
        public ?IconName $icon = null,
        /** Deleting and other destructive actions: red text, last in the menu of further actions */
        public bool $danger = false,
        /** The one action standing out in a row, e.g. picking a medium in the picker: filled in the accent color */
        public bool $primary = false,
        /** Question confirmed before the action is taken, e.g. before deleting */
        public ?string $confirm = null,
        /** Shown but not usable, e.g. without the permission; the action keeps its place */
        public bool $disabled = false,
        /** Shows the icon only, the label stays for assistive technology and as tooltip, e.g. for moving */
        public bool $hiddenLabel = false,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}

    /** @param bool $inMenu whether the action is an item of the menu of further actions instead of a button */
    #[Override]
    public function render(bool $inMenu = false): Html
    {
        return Html::raw($this->renderView($this, $inMenu));
    }
}
