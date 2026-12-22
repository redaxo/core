<?php

use Redaxo\Core\Form\Widget\FileInput;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\HtmlAttributes;

return static function (FileInput $input): void {
    $maxSize = $input->maxSize();
    $maxTotal = $input->maxTotal();
    $maxFiles = $input->maxFiles();

    // all files are sent in one request: beyond these limits PHP drops the whole request or the surplus files
    $limits = $input->multiple && $maxTotal > 0 && $maxFiles > 0
        ? I18n::msg('form_file_max_size_total', Formatter::bytes($maxSize), Formatter::bytes($maxTotal), $maxFiles)
        : I18n::msg('form_file_max_size', Formatter::bytes($maxSize)) ?>
    <div <?= new HtmlAttributes([
        'class' => ['rex-dropzone'],
        'data-rex-dropzone' => true,
        'data-rex-dropzone-max-size' => $maxSize,
        'data-rex-dropzone-max-total' => $maxTotal,
        'data-rex-dropzone-max-files' => $maxFiles,
        'data-rex-dropzone-too-large' => I18n::rawMsg('form_file_too_large', Formatter::bytes($maxSize)),
        'data-rex-dropzone-too-large-total' => I18n::rawMsg('form_file_too_large_total', Formatter::bytes($maxTotal)),
        'data-rex-dropzone-too-many' => I18n::rawMsg('form_file_too_many'),
        'data-rex-dropzone-too-many-files' => I18n::rawMsg('form_file_too_many_files', $maxFiles),
    ]) ?>>
        <p class="rex-dropzone-hint">
            <?= new Icon(IconName::AddMedia)->render() ?>
            <?= I18n::msg($input->multiple ? 'form_file_drop_multiple' : 'form_file_drop_single') ?><br>
            <small><?= $limits ?></small>
        </p>
        <input <?= $input->attributes->with([
            'type' => 'file',
            'name' => $input->name,
            'id' => $input->id,
            'multiple' => $input->multiple,
            'required' => $input->required,
            'disabled' => $input->disabled,
        ]) ?>>
        <p class="rex-dropzone-error" role="alert" hidden></p>
        <ul class="rex-dropzone-files" hidden></ul>
    </div>
<?php };
