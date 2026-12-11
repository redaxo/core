<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Heading of a backend page, optionally followed by its navigation (see {@see Tabs}).
 *
 * With a path the heading reads like one, e.g. "System • Log files • Mail log".
 */
final class PageHeader implements Renderable
{
    use RendersView;

    public function __construct(
        public string|Renderable $heading,
        public string|Renderable $subheading = '',
        public string|Renderable $navigation = '',
        /** @var list<string|Renderable> The pages above the current one, before the heading */
        public array $path = [],
    ) {}
}
