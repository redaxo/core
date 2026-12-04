<?php

use Redaxo\Core\Backend\Accesskey;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

return static function (Button $button): void {
    $label = (string) Html::from($button->label);
    $text = $button->tooltip ?? html_entity_decode(strip_tags($label), ENT_QUOTES | ENT_HTML5);
    $accesskey = null === $button->accesskey ? null : Accesskey::get($button->accesskey);
    $defaults = new HtmlAttributes([
        'title' => null !== $accesskey ? $text . ' [' . $accesskey . ']' : ($button->hiddenLabel || null !== $button->tooltip ? $text : null),
        'accesskey' => $accesskey,
        'data-confirm' => $button->confirm,
    ]);
    $attributes = $defaults->merge($button->attributes)->with([
        'class' => ['rex-button'],
        'data-variant' => ButtonVariant::Secondary === $button->variant ? null : $button->variant->value,
        'data-size' => ButtonSize::Regular === $button->size ? null : $button->size->value,
        'href' => $button->url,
        'type' => null === $button->url ? $button->type : null,
    ]);
    $tag = null === $button->url ? 'button' : 'a';
    $icon = null === $button->icon ? '' : (string) new Icon($button->icon)->render() . ($button->hiddenLabel ? '' : ' ');
    $label = $button->hiddenLabel ? '<span class="rex-u-visually-hidden">' . $label . '</span>' : $label ?>
    <<?= $tag ?> <?= $attributes ?>><?= $icon ?><?= $label ?></<?= $tag ?>>
<?php };
