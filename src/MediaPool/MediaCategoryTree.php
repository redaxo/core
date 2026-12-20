<?php

namespace Redaxo\Core\MediaPool;

use Redaxo\Core\Database\Sql;
use Redaxo\Core\Http\Context;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;

use function in_array;
use function Redaxo\Core\View\escape;

/**
 * The media categories as a tree of links, with the number of media in each of them.
 *
 * The root level and the path to the current category are open, as in the linkmap.
 *
 * @internal
 */
final class MediaCategoryTree
{
    /** @var array<int, int> number of media per category id, `0` for the root level */
    private array $counts = [];

    /** @var list<int> */
    private array $openIds = [];

    /**
     * @param Context $context context of the links, `rex_file_category` and `media_all` are set per link
     * @param int|null $current current category, `0` for the root level and `null` for all media
     */
    public function __construct(
        private readonly Context $context,
        private readonly ?int $current,
    ) {}

    public function render(): string
    {
        $this->counts = [];
        /** @var array{category_id: int|null, count: int} $row */
        foreach (Sql::factory()->getArray('SELECT category_id, COUNT(*) AS count FROM rex_media GROUP BY category_id') as $row) {
            $this->counts[$row['category_id'] ?? 0] = $row['count'];
        }

        $category = $this->current ? MediaCategory::get($this->current) : null;
        $this->openIds = $category ? [...$category->path, $category->id] : [];

        return '<ul class="rex-list rex-mediapool-categories">'
            . $this->item(I18n::msg('pool_all_media'), IconName::Media, ['rex_file_category' => 0, 'media_all' => 1], null === $this->current, array_sum($this->counts))
            . $this->item(I18n::msg('pool_kats_no'), IconName::MediaCategory, ['rex_file_category' => 0, 'media_all' => 0], 0 === $this->current, $this->counts[0] ?? 0)
            . $this->items(MediaCategory::getRootCategories())
            . '</ul>';
    }

    /** @param list<MediaCategory> $categories */
    private function items(array $categories): string
    {
        $items = '';
        foreach ($categories as $category) {
            $open = in_array($category->id, $this->openIds, true);
            $children = $open ? $this->items($category->getChildren()) : '';

            $items .= $this->item(
                escape($category->name),
                $open ? IconName::OpenCategory : IconName::Category,
                ['rex_file_category' => $category->id, 'media_all' => 0],
                $category->id === $this->current,
                $this->counts[$category->id] ?? 0,
                '' === $children ? '' : '<ul class="rex-list">' . $children . '</ul>',
            );
        }

        return $items;
    }

    /**
     * @param string $label escaped label
     * @param array<string, int> $params
     */
    private function item(string $label, IconName $icon, array $params, bool $current, int $count, string $children = ''): string
    {
        return '<li class="rex-list-item">'
            . '<a href="' . $this->context->getUrl($params) . '"' . ($current ? ' aria-current="page"' : '') . '>'
            . (string) new Icon($icon)->render() . ' ' . $label
            . '<span class="rex-list-suffix">' . $count . '</span>'
            . '</a>'
            . $children
            . '</li>';
    }
}
