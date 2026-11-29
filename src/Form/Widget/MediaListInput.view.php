<?php

use Redaxo\Core\Core;
use Redaxo\Core\Form\Widget\ActionButton;
use Redaxo\Core\Form\Widget\MediaListInput;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (MediaListInput $input): void {
    $allowed = !$input->disabled && Core::requireUser()->getComplexPerm('media')->hasMediaPerm();

    $button = static fn (string $action, string $title, string $icon, bool $enabled = true): ActionButton => new ActionButton($action, I18n::rawMsg($title), $icon, disabled: !$enabled) ?>
    <div <?= new HtmlAttributes([
        'data-rex-widget-preview' => $input->preview,
        'data-rex-widget' => 'medialist',
        'data-rex-widget-options' => json_encode(['types' => $input->types, 'category' => $input->categoryId], JSON_THROW_ON_ERROR),
    ]) ?>>
        <div class="rex-input-group">
            <select <?= $input->attributes->with(['class' => ['rex-input'], 'id' => $input->labelTarget(), 'size' => 10, 'disabled' => $input->disabled, 'data-rex-widget-list' => true]) ?>>
                <?php foreach ($input->fileNames as $fileName): ?>
                    <option value="<?= escape($fileName) ?>"><?= escape($fileName) ?></option>
                <?php endforeach ?>
            </select>
            <input type="hidden" name="<?= escape($input->name) ?>" value="<?= escape(implode(',', $input->fileNames)) ?>" data-rex-widget-value>
            <span class="rex-input-group-text">
                <div class="rex-button-group" data-orientation="vertical">
                    <?= $button('move:top', 'form_medialist_move_top', 'rex-icon-top', !$input->disabled)->render() ?>
                    <?= $button('move:up', 'form_medialist_move_up', 'rex-icon-up', !$input->disabled)->render() ?>
                    <?= $button('move:down', 'form_medialist_move_down', 'rex-icon-down', !$input->disabled)->render() ?>
                    <?= $button('move:bottom', 'form_medialist_move_bottom', 'rex-icon-bottom', !$input->disabled)->render() ?>
                </div>
                <div class="rex-button-group" data-orientation="vertical">
                    <?= $button('open', 'form_media_open', 'rex-icon-open-mediapool', $allowed)->render() ?>
                    <?= $button('add', 'form_media_new', 'rex-icon-add-media', $allowed)->render() ?>
                    <?= $button('remove', 'form_media_remove', 'rex-icon-delete-media', $allowed)->render() ?>
                    <?= $button('view', 'form_media_view', 'rex-icon-view-media', $allowed)->render() ?>
                </div>
            </span>
        </div>
        <div class="rex-js-media-preview"></div>
    </div>
<?php };
