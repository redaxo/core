<?php

use Redaxo\Core\Form\Widget\CollectionInput;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

return static function (CollectionInput $input): void {
    $item = static function (Html $fields) use ($input): void { ?>
        <div class="rex-form-collection-item rex-section">
            <?php if (!$input->disabled): ?>
            <div class="rex-section-header rex-u-align-end">
                <?= new Actions([
                    new Action(new Translatable('form_collection_move_up'), icon: IconName::Up, hiddenLabel: true, attributes: new HtmlAttributes(['data-rex-collection-move' => 'up'])),
                    new Action(new Translatable('form_collection_move_down'), icon: IconName::Down, hiddenLabel: true, attributes: new HtmlAttributes(['data-rex-collection-move' => 'down'])),
                    new Action(new Translatable('form_collection_remove'), icon: IconName::Delete, danger: true, attributes: new HtmlAttributes(['data-rex-collection-remove' => true])),
                ])->render() ?>
            </div>
            <?php endif ?>
            <div class="rex-section-body"><?= $fields ?></div>
        </div>
    <?php } ?>
    <div <?= $input->attributes->with([
        'id' => $input->id,
        'data-rex-collection' => true,
        'data-rex-collection-placeholder' => $input->placeholder,
        'data-rex-collection-next' => (string) count($input->items),
        'data-rex-collection-max' => null === $input->max ? null : (string) $input->max,
    ]) ?>>
        <div class="rex-form-collection-items">
            <?php foreach ($input->items as $fields): ?>
                <?php $item($fields) ?>
            <?php endforeach ?>
        </div>
        <?php if (!$input->disabled): ?>
            <template><?php $item($input->template) ?></template>
            <?= new Button(new Translatable('form_collection_add'), icon: IconName::Add, attributes: new HtmlAttributes(['data-rex-collection-add' => true]))->render() ?>
        <?php endif ?>
    </div>
<?php };
