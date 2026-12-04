<?php

namespace Redaxo\Core\View\Component;

use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Renderable;
use Redaxo\Core\View\RendersView;

/**
 * Choice between views of the same content, e.g. the languages or the live and working version of an article: a track
 * of links with the current one set off. It switches the view and triggers nothing, so it doesn't look like buttons.
 *
 * ```php
 * new SegmentedControl('Language', [
 *     new SegmentedControlItem('deutsch', $context->getUrl(['language' => 1]), active: true, online: true),
 *     new SegmentedControlItem('english', $context->getUrl(['language' => 2]), online: false),
 * ]);
 * ```
 */
final class SegmentedControl implements Renderable
{
    use RendersView;

    public function __construct(
        /** Accessible name of the group, e.g. "Language" */
        public string $label,
        /** @var list<SegmentedControlItem> */
        public array $items,
        public HtmlAttributes $attributes = new HtmlAttributes(),
    ) {}
}
