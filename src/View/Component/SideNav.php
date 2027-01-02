<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\Backend\Page;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

use function Redaxo\Core\View\escape;

/**
 * Vertical navigation beside the content of a page, for pages with many subpages.
 *
 * ```php
 * echo new SideNav([
 *     new TabsItem('General', Url::backendPage('my_addon/general'), active: true),
 *     new TabsItem('Mail', Url::backendPage('my_addon/mail'), children: [
 *         new TabsItem('Templates', Url::backendPage('my_addon/mail/templates')),
 *     ]),
 * ], Html::raw($content))->render();
 * ```
 *
 * The backend renders it automatically for the subpages of a {@see Page} with {@see Page::setSideNavigation()}.
 * The children of an item are shown nested below it while the item is active.
 */
final readonly class SideNav implements Renderable
{
    use RendersView;

    /**
     * @param list<TabsItem> $items
     * @param string|Renderable $content plain text is escaped, use {@see Html} for markup
     * @param string|null $headline shown above the items, also the accessible name of the navigation
     * @param HtmlAttributes $attributes further attributes of the `<nav>`
     */
    public function __construct(
        public array $items,
        public string|Renderable $content = '',
        public ?string $headline = null,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}

    /** Navigation of the visible subpages of the given page (and their subpages), in the order of the page. */
    public static function fromPage(Page $page, string|Renderable $content = '', ?string $headline = null): self
    {
        return new self(self::items($page), $content, $headline);
    }

    /** @return list<TabsItem> */
    private static function items(Page $page): array
    {
        $items = [];
        foreach ($page->getSubpages() as $subpage) {
            if ($subpage->isHidden()) {
                continue;
            }
            $icon = $subpage->getIcon();
            $items[] = new TabsItem(
                Html::raw((null === $icon ? '' : '<i class="' . escape($icon) . '" aria-hidden="true"></i> ') . escape($subpage->getTitle())),
                $subpage->getHref(),
                $subpage->isActive(),
                children: self::items($subpage),
            );
        }

        return $items;
    }
}
