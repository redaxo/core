<?php

use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

return static function (Input $input): void {
    $attributes = $input->attributes->with([
        'class' => ['rex-input'],
        'type' => $input->type,
        'name' => $input->name,
        'id' => $input->id,
        'value' => $input->value,
        'required' => $input->required,
        'disabled' => $input->disabled,
    ]);

    if (!$input->actions && !$input->modes) { ?>
        <input <?= $attributes ?>>
        <?php return;
    }

    $descriptionId = ($input->id ?? 'rex-input-' . bin2hex(random_bytes(4))) . '-description' ?>
    <div <?= new HtmlAttributes(['data-rex-widget' => 'field', 'data-rex-widget-mode' => $input->mode]) ?>>
        <?php if ($input->modes): ?>
            <?php /* shown by widgets.js, without JS all buttons are usable */ ?>
            <div class="rex-button-group rex-input-modes rex-u-hidden" role="radiogroup" aria-label="<?= escape(I18n::rawMsg('form_link_type')) ?>" data-rex-widget-modes>
                <?php foreach ($input->modes as $mode): ?>
                    <button <?= new HtmlAttributes([
                        'type' => 'button',
                        'class' => ['rex-button'],
                        'data-size' => 'sm',
                        'role' => 'radio',
                        'aria-checked' => $mode->key === $input->mode ? 'true' : 'false',
                        'tabindex' => $mode->key === $input->mode ? null : '-1',
                        'disabled' => $input->disabled,
                        'data-rex-widget-mode-key' => $mode->key,
                        'data-rex-widget-mode-editable' => $mode->editable,
                        'data-rex-widget-mode-prefix' => $mode->prefix,
                    ]) ?>><?= escape($mode->label) ?></button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <div class="rex-input-group">
            <input <?= $attributes->with(['data-rex-widget-value' => true, 'aria-describedby' => [$descriptionId]]) ?>>
            <?php if ($input->actions): ?>
                <span class="rex-input-group-actions">
                    <?php foreach ($input->actions as $action): ?>
                        <?= $action->render() ?>
                    <?php endforeach ?>
                </span>
            <?php endif ?>
        </div>
        <p <?= new HtmlAttributes([
            'class' => ['rex-field-note'],
            'id' => $descriptionId,
            'data-rex-widget-label' => true,
            'aria-live' => 'polite',
            'hidden' => null === $input->description,
        ]) ?>><?= null === $input->description ? '' : Html::from($input->description) ?></p>
    </div>
<?php };
