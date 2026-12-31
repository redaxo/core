<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\Backend\Page;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

use function Redaxo\Core\View\escape;

/**
 * Vertical navigation beside the content of a page, e.g. the settings of the addons in the system page.
 *
 * ```php
 * echo new SideNav([
 *     new TabsItem('Proxy', Url::backendPage('system/addons/proxy'), active: true),
 *     new TabsItem('Fonts', Url::backendPage('system/addons/fonts')),
 * ], Html::raw($content))->render();
 * ```
 *
 * Subpages of a {@see Page} with {@see Page::setSideNavigation()} become items with {@see self::fromPage()}.
 */
final readonly class SideNav implements Renderable
{
    use RendersView;

    /**
     * @param list<TabsItem> $items
     * @param string|Renderable $content plain text is escaped, use {@see Html} for markup
     * @param string|null $headline shown above the items
     * @param HtmlAttributes $attributes further attributes of the `<nav>`, e.g. an `aria-label`
     */
    public function __construct(
        public array $items,
        public string|Renderable $content = '',
        public ?string $headline = null,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}

    /** Navigation of the visible subpages of the given page, sorted by title. */
    public static function fromPage(Page $page, string|Renderable $content = '', ?string $headline = null): self
    {
        $items = [];
        foreach ($page->getSubpages() as $subpage) {
            if ($subpage->isHidden()) {
                continue;
            }
            // like the main navigation: pages without an icon of their own get the addon icon
            $icon = $subpage->getIcon() ?? 'rex-icon rex-icon-package-addon';
            $items[] = new TabsItem(
                Html::raw('<i class="' . escape($icon) . '" aria-hidden="true"></i> ' . escape($subpage->getTitle())),
                $subpage->getHref(),
                $subpage->isActive(),
            );
        }
        usort($items, static fn (TabsItem $a, TabsItem $b): int => strnatcasecmp(trim(strip_tags((string) Html::from($a->label))), trim(strip_tags((string) Html::from($b->label)))));

        return new self($items, $content, $headline);
    }
}
