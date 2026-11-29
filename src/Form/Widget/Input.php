<?php

namespace Redaxo\Core\Form\Widget;

use Redaxo\Core\Form\Action\FieldAction;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Single-line `<input>`, e.g. of type `text`, `email`, `date` or `time`.
 *
 * Attributes that only apply to some types (`maxlength`, `min`, `max`, `step`, `placeholder` …) are passed via
 * `attributes`.
 */
final class Input implements Widget
{
    use RendersView;

    public function __construct(
        public string $name,
        public ?string $value = null,
        public ?string $id = null,
        public string $type = 'text',
        public bool $required = false,
        public bool $disabled = false,
        public HtmlAttributes $attributes = new HtmlAttributes(),
        /** @var list<ActionButton> Buttons next to the input, see {@see FieldAction}. */
        public array $actions = [],
        /** Text below the input describing the value, e.g. the name of the article of `redaxo://5`. */
        public string|Renderable|null $description = null,
        /** @var list<InputMode> Options of a type switch above the input, which shows only the actions of the selected one. */
        public array $modes = [],
        /** Key of the selected mode. */
        public ?string $mode = null,
    ) {}

    public function labelTarget(): ?string
    {
        return $this->id;
    }
}
