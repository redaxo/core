<?php

use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\SegmentedControl;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

return static function (SegmentedControl $control): void { ?>
    <div <?= $control->attributes->with(['class' => ['rex-segmented'], 'role' => 'group', 'aria-label' => $control->label]) ?>>
        <?php foreach ($control->items as $item): ?>
            <a <?= new HtmlAttributes(['class' => ['rex-segmented-item'], 'href' => $item->url, 'aria-current' => $item->active ? 'true' : null]) ?>>
                <?php if (null !== $item->online): ?>
                    <span class="rex-segmented-dot" data-state="<?= $item->online ? 'on' : 'off' ?>" aria-hidden="true"></span>
                <?php endif ?>
                <?= Html::from($item->label) ?>
                <?php if (false === $item->online): ?>
                    <span class="rex-u-visually-hidden">(<?= I18n::msg('status_offline') ?>)</span>
                <?php endif ?>
            </a>
        <?php endforeach ?>
    </div>
<?php };
