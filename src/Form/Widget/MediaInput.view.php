<?php

use Redaxo\Core\Core;
use Redaxo\Core\Form\Widget\ActionButton;
use Redaxo\Core\Form\Widget\MediaInput;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\HtmlAttributes;

return static function (MediaInput $input): void {
    $allowed = !$input->disabled && Core::requireUser()->getComplexPerm('media')->hasMediaPerm();

    $button = static fn (string $action, string $title, string $icon): ActionButton => new ActionButton($action, I18n::rawMsg($title), $icon, disabled: !$allowed) ?>
    <div <?= new HtmlAttributes([
        'data-rex-widget-preview' => $input->preview,
        'data-rex-widget' => 'media',
        'data-rex-widget-options' => json_encode(['types' => $input->types, 'category' => $input->categoryId], JSON_THROW_ON_ERROR),
    ]) ?>>
        <div class="rex-input-group">
            <input <?= $input->attributes->with(['class' => ['rex-input'], 'type' => 'text', 'name' => $input->name, 'value' => (string) $input->fileName, 'id' => $input->labelTarget(), 'readonly' => true, 'disabled' => $input->disabled, 'data-rex-widget-value' => true]) ?>>
            <span class="rex-input-group-actions">
                <?= $button('open', 'form_media_open', 'rex-icon-open-mediapool')->render() ?>
                <?= $button('add', 'form_media_new', 'rex-icon-add-media')->render() ?>
                <?= $button('remove', 'form_media_remove', 'rex-icon-delete-media')->render() ?>
                <?= $button('view', 'form_media_view', 'rex-icon-view-media')->render() ?>
            </span>
        </div>
        <div class="rex-js-media-preview"></div>
    </div>
<?php };
