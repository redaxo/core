<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\Backend\Page;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

use function array_any;
use function Redaxo\Core\View\escape;

/**
 * Vertical navigation beside the content of a page, for pages with many subpages.
 *
 * ```php
 * echo new SideNav([
 *     new SideNavItem('General', Url::backendPage('my_addon/general'), current: true),
 *     new SideNavItem('Mail', Url::backendPage('my_addon/mail'), suffix: new Badge('3'), children: [
 *         new SideNavItem('Templates', Url::backendPage('my_addon/mail/templates')),
 *     ]),
 * ], Html::raw($content), headline: 'Categories', options: $editButton)->render();
 * ```
 *
 * The backend renders it automatically for the subpages of a {@see Page} with {@see Page::setSideNavigation()}.
 * The children of an item are shown nested below it while it is open, by default while it contains the current item.
 */
final readonly class SideNav implements Renderable
{
    use RendersView;

    /**
     * @param list<SideNavItem> $items
     * @param string|Renderable $content plain text is escaped, use {@see Html} for markup
     * @param string|null $headline shown above the items, also the accessible name of the navigation
     * @param Renderable|null $options controls beside the headline, e.g. a button to manage the items
     * @param HtmlAttributes $attributes further attributes of the `<nav>`
     */
    public function __construct(
        public array $items,
        public string|Renderable $content = '',
        public ?string $headline = null,
        public ?Renderable $options = null,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}

    /** Navigation of the visible subpages of the given page (and their subpages), in the order of the page. */
    public static function fromPage(Page $page, string|Renderable $content = '', ?string $headline = null): self
    {
        return new self(self::items($page), $content, $headline);
    }

    /** @return list<SideNavItem> */
    private static function items(Page $page): array
    {
        $items = [];
        foreach ($page->getSubpages() as $subpage) {
            if ($subpage->isHidden()) {
                continue;
            }
            $icon = $subpage->getIcon();
            $children = self::items($subpage);
            $items[] = new SideNavItem(
                $subpage->getTitle(),
                $subpage->getHref(),
                // active pages are the current one and its ancestors
                current: $subpage->isActive() && !array_any($children, static fn (SideNavItem $child): bool => $child->containsCurrent()),
                icon: null === $icon ? null : Html::raw('<i class="' . escape($icon) . '" aria-hidden="true"></i>'),
                children: $children,
            );
        }

        return $items;
    }
}
