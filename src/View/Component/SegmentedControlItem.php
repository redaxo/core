<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\Html;
use Redaxo\Core\View\Renderable;

/** Item of {@see SegmentedControl}. */
final readonly class SegmentedControlItem
{
    /**
     * @param string|Renderable $label plain text is escaped, use {@see Html} for markup
     * @param bool|null $online state of the item shown as a dot in front of the label, e.g. of a language
     */
    public function __construct(
        public string|Renderable $label,
        public string $url,
        public bool $active = false,
        public ?bool $online = null,
    ) {}
}
