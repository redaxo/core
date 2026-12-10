<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * State that can be switched, e.g. online/offline or active/inactive: a pill with a dot, green when on.
 *
 * Switches by the link `url`, offers the `choices` in a menu when there are more than two states, and only shows the
 * state without either, e.g. without the permission to switch it.
 */
final class StatusToggle implements Renderable
{
    use RendersView;

    public function __construct(
        /** The current state, e.g. "online" */
        public string|Renderable $label,
        public bool $on,
        /** Link switching to the other state */
        public ?string $url = null,
        /** @var list<array{label: string|Renderable, url: string, active?: bool}> states to choose from in a menu */
        public array $choices = [],
        /** Question confirmed before switching, with `choices` before switching to one of them */
        public ?string $confirm = null,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}
}
