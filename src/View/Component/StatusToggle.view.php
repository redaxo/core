<?php

use Redaxo\Core\View\Component\StatusToggle;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

return static function (StatusToggle $status): void {
    // with choices the confirmation belongs to them, not to the button opening the menu
    $confirm = [] === $status->choices ? $status->confirm : null;
    $attributes = new HtmlAttributes(['data-confirm' => $confirm])->merge($status->attributes)->with([
        'class' => ['rex-status'],
        'data-state' => $status->on ? 'on' : 'off',
    ]);
    $label = Html::from($status->label) ?>
    <?php if ([] !== $status->choices): ?>
        <div class="rex-dropdown">
            <button <?= $attributes->with(['type' => 'button', 'data-rex-dropdown' => true, 'aria-expanded' => 'false']) ?>><?= $label ?> <span class="rex-caret" aria-hidden="true"></span></button>
            <ul class="rex-dropdown-menu" data-align="end">
                <?php foreach ($status->choices as $choice): ?>
                    <li><a <?= new HtmlAttributes([
                        'href' => $choice['url'],
                        'aria-current' => ($choice['active'] ?? false) ? 'true' : null,
                        'data-confirm' => ($choice['active'] ?? false) ? null : $status->confirm,
                    ]) ?>><?= Html::from($choice['label']) ?></a></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php elseif (null !== $status->url): ?>
        <a <?= $attributes->with(['href' => $status->url]) ?>><?= $label ?></a>
    <?php else: ?>
        <span <?= $attributes ?>><?= $label ?></span>
    <?php endif ?>
<?php };
