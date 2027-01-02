<?php

use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\SideNav;
use Redaxo\Core\View\Component\SideNavItem;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (SideNav $nav): void {
    /** @param list<SideNavItem> $items */
    $list = static function (array $items) use (&$list): void { ?>
        <ul class="rex-sidenav-list">
            <?php foreach ($items as $item): ?>
                <?php
                $label = (null === $item->icon ? '' : trim((string) $item->icon->render()) . ' ')
                    . '<span class="rex-sidenav-label">' . (string) Html::from($item->label) . '</span>'
                    . (null === $item->suffix ? '' : '<span class="rex-sidenav-suffix">' . (is_int($item->suffix) ? (string) $item->suffix : (string) Html::from($item->suffix)) . '</span>');
                $open = $item->children && $item->isOpen();
                ?>
                <li <?= $item->attributes->with(['class' => ['rex-sidenav-item'], 'data-state' => $item->containsCurrent() ? 'active' : null]) ?>>
                    <div class="rex-sidenav-row">
                        <?php if (null === $item->href): ?>
                            <span class="rex-sidenav-link"><?= $label ?></span>
                        <?php else: ?>
                            <a <?= $item->linkAttributes->with(['href' => $item->href, 'class' => ['rex-sidenav-link'], 'aria-current' => $item->current ? 'page' : null]) ?>><?= $label ?></a>
                        <?php endif ?>
                        <?php if (null !== $item->actions): ?>
                            <span class="rex-sidenav-actions"><?= $item->actions->render() ?></span>
                        <?php endif ?>
                    </div>
                    <?php if ($open): ?>
                        <?php $list($item->children) ?>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php };

    $attributes = new HtmlAttributes(['aria-label' => $nav->headline ?? I18n::rawMsg('navigation_subpages')])->merge($nav->attributes)->with(['class' => ['rex-sidenav']]) ?>
    <div class="rex-sidenav-layout">
        <nav <?= $attributes ?>>
            <?php if (null !== $nav->headline || null !== $nav->options): ?>
                <div class="rex-sidenav-header">
                    <?php if (null !== $nav->headline): ?>
                        <p class="rex-sidenav-headline"><?= escape($nav->headline) ?></p>
                    <?php endif ?>
                    <?php if (null !== $nav->options): ?>
                        <div class="rex-sidenav-options"><?= $nav->options->render() ?></div>
                    <?php endif ?>
                </div>
            <?php endif ?>
            <?php $list($nav->items) ?>
        </nav>
        <div class="rex-sidenav-content">
            <?= Html::from($nav->content) ?>
        </div>
    </div>
<?php };
