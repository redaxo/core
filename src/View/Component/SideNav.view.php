<?php

use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\SideNav;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

return static function (SideNav $nav): void {
    $attributes = new HtmlAttributes(['aria-label' => $nav->headline ?? I18n::rawMsg('navigation_subpages')])->merge($nav->attributes)->with(['class' => ['rex-sidenav']]) ?>
    <div class="rex-sidenav-layout">
        <nav <?= $attributes ?>>
            <?php if (null !== $nav->headline): ?>
                <p class="rex-sidenav-headline"><?= Html::from($nav->headline) ?></p>
            <?php endif ?>
            <ul class="rex-sidenav-list">
                <?php foreach ($nav->items as $item): ?>
                    <li class="rex-sidenav-item">
                        <a <?= $item->linkAttributes->with(['href' => $item->href, 'class' => ['rex-sidenav-link'], 'aria-current' => $item->active ? 'page' : null]) ?>><?= Html::from($item->label) ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>
        <div class="rex-sidenav-content">
            <?= Html::from($nav->content) ?>
        </div>
    </div>
<?php };
