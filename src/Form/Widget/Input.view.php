<?php

use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Form\Widget\InputMode;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Component\Dropdown;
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

    $currentLabel = '';
    foreach ($input->modes as $mode) {
        if ($mode->key === $input->mode) {
            $currentLabel = $mode->label;
        }
    }
    $descriptionId = ($input->id ?? 'rex-input-' . bin2hex(random_bytes(4))) . '-description' ?>
    <div <?= new HtmlAttributes(['data-rex-widget' => 'field', 'data-rex-widget-mode' => $input->mode]) ?>>
        <div class="rex-input-group">
            <input <?= $attributes->with(['data-rex-widget-value' => true, 'aria-describedby' => [$descriptionId]]) ?>>
            <?php if ($input->actions): ?>
                <span class="rex-input-group-actions">
                    <?php foreach ($input->actions as $action): ?>
                        <?= $action->render() ?>
                    <?php endforeach ?>
                </span>
            <?php endif ?>
            <?php if ($input->modes): ?>
                <?php /* type switch as last part of the group, shown by widgets.js; without JS all buttons are usable */ ?>
                <div class="rex-input-group-actions rex-dropdown rex-u-hidden" data-rex-widget-modes>
                    <?= new Dropdown(
                        items: array_map(static fn (InputMode $mode): array => ['title' => Html::raw('<a ' . (string) new HtmlAttributes([
                            'href' => '#',
                            'role' => 'menuitemradio',
                            'aria-checked' => $mode->key === $input->mode ? 'true' : 'false',
                            'data-rex-widget-mode-key' => $mode->key,
                            'data-rex-widget-mode-editable' => $mode->editable,
                            'data-rex-widget-mode-prefix' => $mode->prefix,
                        ]) . '>' . escape($mode->label) . '</a>')], $input->modes),
                        prefix: Html::raw('<span class="rex-u-visually-hidden">' . escape(I18n::rawMsg('form_link_type')) . ': </span><span data-rex-widget-mode-label>' . escape($currentLabel) . '</span>'),
                        header: I18n::msg('form_link_type'),
                        alignEnd: true,
                        disabled: $input->disabled,
                        wrapped: false,
                    )->render() ?>
                </div>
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
