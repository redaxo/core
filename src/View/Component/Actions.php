<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Small tools acting on an object, e.g. on a slice or a table row: buttons in a row, further actions in a menu.
 *
 * In a table the main action (edit) stays visible and all others go to the menu, so every row has the same width
 * however many actions there are:
 *
 * ```php
 * new Actions(
 *     [new Action(new Translatable('edit'), $editUrl, IconName::Edit)],
 *     menu: [
 *         new Action(new Translatable('duplicate'), $copyUrl, IconName::Duplicate),
 *         new Action(new Translatable('delete'), $deleteUrl, IconName::Delete, danger: true, confirm: I18n::rawMsg('delete') . '?'),
 *     ],
 * );
 * ```
 *
 * Destructive actions are moved to the end of the menu, below a divider.
 */
final class Actions implements Renderable
{
    use RendersView;

    public function __construct(
        /** @var list<Action> visible as buttons */
        public array $actions,
        /** @var list<Action> in the menu behind the "…" button */
        public array $menu = [],
        /** Label of the menu button, e.g. naming the object of the row for assistive technology */
        public ?string $menuLabel = null,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}
}
