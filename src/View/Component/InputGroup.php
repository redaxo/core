<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\Form\Widget\Widget;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Fields joined with text and buttons to one control, e.g. a search field with its submit button.
 *
 * Items are placed by their type: widgets become the fields, buttons the actions (styled as part of the field), and
 * anything else, like an {@see Icon} or a text (a plain string is escaped), a label attached to the fields.
 */
final class InputGroup implements Renderable
{
    use RendersView;

    public function __construct(
        /** @var non-empty-list<Widget|Button|Renderable|string> */
        public array $items,
        /** Marks the group as search or filter of the page (`<search>`) */
        public bool $search = false,
        public ButtonSize $size = ButtonSize::Regular,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}
}
