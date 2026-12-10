<?php

use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

/** Within the menu of {@see Actions} (`$inMenu`) the action is an item of the menu, otherwise a small button. */
return static function (Action $action, bool $inMenu = false): void {
    $label = (string) Html::from($action->label);
    $hidden = $action->hiddenLabel && !$inMenu;
    $link = null !== $action->url && !$action->disabled;
    $defaults = new HtmlAttributes([
        'title' => $hidden ? html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5) : null,
        'data-confirm' => $action->confirm,
        'type' => $link ? null : 'button',
    ]);
    $attributes = $defaults->merge($action->attributes)->with([
        'class' => $inMenu ? [] : ['rex-button'],
        'data-size' => $inMenu ? null : ButtonSize::ExtraSmall->value,
        'data-variant' => !$inMenu && $action->primary ? 'primary' : null,
        'data-tone' => $action->danger ? 'danger' : null,
        'href' => $link ? $action->url : null,
        'disabled' => !$link && $action->disabled,
    ]);
    $tag = $link ? 'a' : 'button';
    $icon = null === $action->icon ? '' : (string) new Icon($action->icon)->render() . ($hidden ? '' : ' ');
    $label = $hidden ? '<span class="rex-u-visually-hidden">' . $label . '</span>' : $label ?>
    <<?= $tag ?> <?= $attributes ?>><?= $icon ?><?= $label ?></<?= $tag ?>>
<?php };
