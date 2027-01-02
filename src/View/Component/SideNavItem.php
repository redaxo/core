<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;

/**
 * Item of {@see SideNav}.
 *
 * ```php
 * new SideNavItem('Images', Url::backendPage('my_addon/images'), icon: new Icon(IconName::Category), suffix: 42, children: [
 *     new SideNavItem('Logos', Url::backendPage('my_addon/images/logos'), current: true, suffix: new Badge('new')),
 * ]);
 * ```
 */
final readonly class SideNavItem
{
    /**
     * @param string|Renderable $label plain text is escaped, use {@see Html} for markup
     * @param string|null $href without it the item is shown as text
     * @param bool $current whether the item is the current page, it gets `aria-current="page"`
     * @param bool|null $open whether the children are shown; `null` for open while the item or one of its
     *     descendants is current
     * @param Renderable|null $icon in front of the label, e.g. an {@see Icon}
     * @param string|int|Renderable|null $suffix at the end of the link, e.g. a number or a {@see Badge}
     * @param Renderable|null $actions controls beside the link, e.g. a small {@see Button}
     * @param list<SideNavItem> $children
     * @param HtmlAttributes $attributes further attributes of the `<li>`
     * @param HtmlAttributes $linkAttributes further attributes of the link, e.g. `data-rex-modal`
     */
    public function __construct(
        public string|Renderable $label,
        public ?string $href = null,
        public bool $current = false,
        public ?bool $open = null,
        public ?Renderable $icon = null,
        public string|int|Renderable|null $suffix = null,
        public ?Renderable $actions = null,
        public array $children = [],
        public HtmlAttributes $attributes = new HtmlAttributes(),
        public HtmlAttributes $linkAttributes = new HtmlAttributes(),
    ) {}

    public function isOpen(): bool
    {
        return $this->open ?? $this->containsCurrent();
    }

    /** Whether the item or one of its descendants is the current page. */
    public function containsCurrent(): bool
    {
        if ($this->current) {
            return true;
        }
        foreach ($this->children as $child) {
            if ($child->containsCurrent()) {
                return true;
            }
        }

        return false;
    }
}
