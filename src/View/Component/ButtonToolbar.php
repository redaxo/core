<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/** Buttons in a row with space between them, e.g. save and cancel of a form row; {@see ButtonGroup} joins them instead. */
final class ButtonToolbar implements Renderable
{
    use RendersView;

    public function __construct(
        /** @var list<Renderable> */
        public array $buttons,
    ) {}
}
