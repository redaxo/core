<?php

use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\SideNav;
use Redaxo\Core\View\Component\TabsItem;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

return static function (SideNav $nav): void {
    /** @param list<TabsItem> $items */
    $list = static function (array $items, int $level) use (&$list): void { ?>
        <ul class="rex-sidenav-list" data-level="<?= $level ?>">
            <?php foreach ($items as $item): ?>
                <li <?= $item->attributes->with(['class' => ['rex-sidenav-item']]) ?>>
                    <?php $label = (null === $item->icon ? '' : trim((string) $item->icon->render()) . ' ') . (string) Html::from($item->label) ?>
                    <?php if (null === $item->href): ?>
                        <span class="rex-sidenav-link"><?= $label ?></span>
                    <?php else: ?>
                        <a <?= $item->linkAttributes->with(['href' => $item->href, 'class' => ['rex-sidenav-link'], 'aria-current' => $item->active ? 'page' : null]) ?>><?= $label ?></a>
                    <?php endif ?>
                    <?php if ($item->active && $item->children): ?>
                        <?php $list($item->children, $level + 1) ?>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php };

    $attributes = new HtmlAttributes(['aria-label' => $nav->headline ?? I18n::rawMsg('navigation_subpages')])->merge($nav->attributes)->with(['class' => ['rex-sidenav']]) ?>
    <div class="rex-sidenav-layout">
        <nav <?= $attributes ?>>
            <?php if (null !== $nav->headline): ?>
                <p class="rex-sidenav-headline"><?= Html::from($nav->headline) ?></p>
            <?php endif ?>
            <?php $list($nav->items, 1) ?>
        </nav>
        <div class="rex-sidenav-content">
            <?= Html::from($nav->content) ?>
        </div>
    </div>
<?php };
