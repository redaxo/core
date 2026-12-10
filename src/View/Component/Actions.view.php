<?php

use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (Actions $actions): void {
    $regular = array_values(array_filter($actions->menu, static fn (Action $action): bool => !$action->danger));
    $danger = array_values(array_filter($actions->menu, static fn (Action $action): bool => $action->danger));
    $menuLabel = $actions->menuLabel ?? I18n::rawMsg('actions_more') ?>
    <div <?= $actions->attributes->with(['class' => ['rex-actions']]) ?>>
        <?php foreach ($actions->actions as $action): ?>
            <?= $action->render() ?>
        <?php endforeach ?>
        <?php if ([] !== $actions->menu): ?>
            <div class="rex-dropdown">
                <button <?= new HtmlAttributes([
                    'class' => ['rex-button'],
                    'data-size' => ButtonSize::ExtraSmall->value,
                    'data-shape' => 'square',
                    'type' => 'button',
                    'data-rex-dropdown' => true,
                    'aria-expanded' => 'false',
                    'title' => $menuLabel,
                ]) ?>><?= new Icon(IconName::More)->render() ?><span class="rex-u-visually-hidden"><?= escape($menuLabel) ?></span></button>
                <ul class="rex-dropdown-menu rex-actions-menu" data-align="end">
                    <?php foreach ($regular as $action): ?>
                        <li><?= $action->render(true) ?></li>
                    <?php endforeach ?>
                    <?php if ([] !== $regular && [] !== $danger): ?>
                        <li class="rex-dropdown-divider" role="separator"></li>
                    <?php endif ?>
                    <?php foreach ($danger as $action): ?>
                        <li><?= $action->render(true) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>
    </div>
<?php };
