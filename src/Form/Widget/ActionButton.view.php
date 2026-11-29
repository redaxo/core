<?php

use Redaxo\Core\Form\Widget\ActionButton;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (ActionButton $button): void { ?>
    <button <?= new HtmlAttributes([
        'type' => 'button',
        'class' => ['rex-button'],
        'data-variant' => 'field',
        'data-rex-widget-action' => $button->action,
        'data-rex-widget-action-options' => $button->options ? json_encode($button->options, JSON_THROW_ON_ERROR) : null,
        'title' => $button->label,
        'aria-label' => $button->label,
        'disabled' => $button->disabled,
        'data-rex-widget-mode' => $button->mode,
    ]) ?>><i class="rex-icon <?= escape($button->icon) ?>" aria-hidden="true"></i></button>
<?php };
