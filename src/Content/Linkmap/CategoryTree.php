<?php

namespace Redaxo\Core\Content\Linkmap;

use Override;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Http\Context;

use function count;
use function Redaxo\Core\View\escape;

/**
 * @internal
 */
final class CategoryTree extends CategoryTreeRenderer
{
    public function __construct(
        private readonly Context $context,
    ) {}

    #[Override]
    protected function treeItem(Category $cat, string $liClasses, string $linkClasses, string $subHtml, string $liIcon): string
    {
        if ('' != $liClasses) {
            $liClasses = ' class="' . rtrim($liClasses) . '"';
        }

        if ('' != $linkClasses) {
            $linkClasses = ' class="' . rtrim($linkClasses) . '"';
        }

        $label = self::formatLabel($cat);

        $countChildren = count($cat->getChildren());
        $badgeCat = ($countChildren > 0) ? '<span class="rex-badge" data-shape="pill">' . $countChildren . '</span>' : '';
        $li = '';
        $li .= '<li' . $liClasses . '>';
        // the categories on the path to the current one
        $current = str_contains($linkClasses, 'rex-active') ? ' aria-current="location"' : '';
        $li .= '<a' . $linkClasses . $current . ' href="' . $this->context->getUrl(['category_id' => $cat->id]) . '">' . $liIcon . escape($label) . '<span class="rex-list-suffix">' . $cat->id . '</span></a>';
        $li .= $badgeCat;
        $li .= $subHtml;
        $li .= '</li>' . "\n";

        return $li;
    }
}
