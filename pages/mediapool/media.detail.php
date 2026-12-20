<?php

use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaManager\MediaManager;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaDetailSidebar;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaFormEdit;
use Redaxo\Core\MediaPool\FocusPoint;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaCategory;
use Redaxo\Core\MediaPool\MediaCategoryChoices;
use Redaxo\Core\MediaPool\MediaHandler;
use Redaxo\Core\MetaInfo\MetaContext;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Breakpoint;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Grid;
use Redaxo\Core\View\Component\GridColumn;
use Redaxo\Core\View\Component\GridColumnRule;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\View;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function Redaxo\Core\View\escape;

assert(isset($rexFileCategory) && is_int($rexFileCategory));
assert(isset($picker) && is_string($picker));
assert(isset($argFields) && is_string($argFields));
assert(isset($toolbar) && is_string($toolbar));
/** @psalm-suppress RedundantCondition */
assert(isset($csrf) && $csrf instanceof CsrfToken);

// defaults for globals passed in from index.php
if (!isset($success)) {
    $success = '';
}
if (!isset($error)) {
    $error = '';
}
if (!isset($fileId)) {
    $fileId = 0;
}

$perm = Core::requireUser()->getComplexPerm('media');

if (Request::post('btn_delete', 'string')) {
    if (!$csrf->isValid()) {
        $error = I18n::msg('csrf_token_invalid');
    } else {
        $sql = Sql::factory()->setQuery('SELECT filename FROM rex_media WHERE id = ?', [$fileId]);
        $media = null;
        if (1 == $sql->getRows()) {
            $media = Media::get($sql->getStringValue('filename'));
        }

        if ($media) {
            $filename = $media->fileName;
            if ($perm->hasCategoryPerm($media->categoryId)) {
                try {
                    MediaHandler::delete($filename);
                    $success = I18n::msg('pool_file_deleted');
                    $fileId = 0;

                    return;
                } catch (UserMessageException $e) {
                    $error = $e->getMessage();
                }
            } else {
                $error = I18n::msg('no_rights_to_this_function');
            }
        } else {
            $error = I18n::msg('pool_file_not_found');
            $fileId = 0;
        }
    }
}

$meta = null;

if (Request::post('btn_update', 'string')) {
    if (!$csrf->isValid()) {
        $error = I18n::msg('csrf_token_invalid');
    } else {
        $gf = Sql::factory();
        $gf->setQuery('SELECT * FROM rex_media WHERE id = ?', [$fileId]);
        if (1 != $gf->getRows()) {
            $error = I18n::msg('pool_file_not_found');
            $fileId = 0;
        } elseif (!$perm->hasCategoryPerm($gf->getNullableIntValue('category_id')) || !$perm->hasCategoryPerm($rexFileCategory)) {
            $error = I18n::msg('no_rights_to_this_function');
        } else {
            $filename = $gf->getStringValue('filename');
            $data = [];
            $data['category_id'] = $rexFileCategory ?: null;
            $data['title'] = Request::request('ftitle', 'string');

            /** @var mixed $file */
            $file = Core::getRequest()->files->get('file_new');
            if ($file instanceof UploadedFile) {
                $data['file'] = $file;
            }

            // only sent for images with the focus point picker; empty removes the point
            if (Core::getRequest()->request->has('focus_point')) {
                $data['focus_point'] = FocusPoint::fromString(Request::post('focus_point', 'string'));
            }

            $meta = new MetaForm(new MetaContext(MetaEntity::Media, Media::get($filename), mediaCategory: $rexFileCategory > 0 ? MediaCategory::get($rexFileCategory) : null));

            try {
                if (!$meta->submit()) {
                    throw new UserMessageException(I18n::msg('minfo_metadata_invalid'));
                }

                MediaHandler::edit($filename, Language::getCurrentId(), $data, $meta->values());
                $success = I18n::msg('pool_file_infos_updated');
            } catch (UserMessageException $e) {
                $error = $e->getMessage();
            }
        }
    }
}

// the shared columns together with the translation of the current language
$gf = Sql::factory();
$gf->setQuery('SELECT m.*, l.* FROM rex_media m JOIN rex_media_translation l ON l.media_id = m.id WHERE m.id = ? AND l.language_id = ?', [(int) $fileId, Language::getCurrentId()]);
if (1 != $gf->getRows()) {
    $error = I18n::msg('pool_file_not_found');
    $fileId = 0;

    return;
}

$TPERM = false;
if ($perm->hasCategoryPerm($gf->getNullableIntValue('category_id'))) {
    $TPERM = true;
}

// a failed update shows the submitted title again, like the submitted meta values
$ftitle = $meta?->hasErrors() ? Request::request('ftitle', 'string') : $gf->getStringValue('title');
$fname = $gf->getStringValue('filename');
$media = Media::get($fname) ?? throw new LogicException(sprintf('Media "%s" does not exist.', $fname));
$ffiletype = $gf->getNullableStringValue('filetype');
$ffileSize = $gf->getIntValue('filesize');
$ffileSize = Formatter::bytes($ffileSize);
$rexFileCategory = $gf->getNullableIntValue('category_id') ?? 0;

$sidebar = '';
$addExtInfo = '';
$encodedFname = urlencode($fname);

$fileExt = File::extension($fname);
$isSvg = 'svg' === $fileExt;

$fwidth = $gf->getNullableIntValue('width') ?? 0;
$fheight = $gf->getNullableIntValue('height') ?? 0;

if ($fwidth > 0 && $fheight > 0) {
    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_img_width') . ' / ' . I18n::msg('pool_img_height') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . $fwidth . 'px / ' . $fheight . 'px</p>';

    $fragment = new Fragment();
    $fragment->setVar('elements', [$e], false);
    $addExtInfo = $fragment->parse('core/form/form.php');
}

// show a preview whenever one can be produced: SVG (rendered by the browser) or any format the
// image driver can actually rasterise here (images always, plus e.g. PDF with Imagick + Ghostscript)
if ($isSvg || MediaManager::canPreview($fileExt)) {
    if (!is_file(Path::media($fname))) {
        $sidebar = '<i class="rex-mime rex-mime-error" aria-hidden="true"></i><span class="rex-u-visually-hidden">' . $fname . '</span>';
    } else {
        if ($isSvg) {
            $rfwidth = min($fwidth, 200);
            $width = $rfwidth > 0 ? ' width="' . $rfwidth . '"' : '';
            $imgn = Url::media($fname) . '?buster=' . $gf->getDateTimeValue('updatedate');
            $imgMax = Url::media($fname);
        } else {
            $width = '';
            $imgn = MediaManager::getUrl('rex_media_medium', $encodedFname, $gf->getDateTimeValue('updatedate'));
            $imgMax = MediaManager::getUrl('rex_media_large', $encodedFname, $gf->getDateTimeValue('updatedate'));
        }

        $sidebar = '
                <a href="' . $imgMax . '">
                    <img class="rex-u-img-fluid" src="' . $imgn . '"' . $width . ' alt="' . escape($ftitle) . '" title="' . escape($ftitle) . '" />
                </a>';

        // images that media types can crop get the focus point picker in place of the plain preview
        if (!$isSvg && $TPERM && $fwidth > 0 && $fheight > 0 && str_starts_with((string) $ffiletype, 'image/')) {
            $sidebar = '
                <div data-rex-focuspoint>
                    <input type="hidden" name="focus_point" value="' . escape((string) $media->focusPoint) . '" />
                    <div class="rex-focuspoint-image" tabindex="0" role="application" aria-label="' . I18n::msg('pool_focuspoint_image') . '">
                        <img class="rex-u-img-fluid" src="' . $imgn . '" alt="' . escape($ftitle) . '" />
                        <span class="rex-focuspoint-marker" aria-hidden="true"></span>
                    </div>
                    <p class="rex-focuspoint-info">
                        <span class="rex-u-text-muted">' . I18n::msg('pool_focuspoint') . '</span>
                        <output aria-live="polite" data-rex-focuspoint-none="' . I18n::msg('pool_focuspoint_none') . '"></output>
                    </p>
                    <p class="rex-focuspoint-hint rex-u-text-muted">' . I18n::msg('pool_focuspoint_hint') . '</p>
                    <div class="rex-button-toolbar">
                        ' . (string) new Button(new Translatable('pool_focuspoint_reset'), size: ButtonSize::Small, attributes: new HtmlAttributes(['data-rex-focuspoint-action' => 'reset']))->render() . '
                        ' . (string) new Button(new Translatable('pool_focuspoint_remove'), size: ButtonSize::Small, attributes: new HtmlAttributes(['data-rex-focuspoint-action' => 'remove']))->render() . '
                        ' . (string) new Button(new Translatable('pool_focuspoint_open'), $imgMax, IconName::View, size: ButtonSize::Small, hiddenLabel: true, attributes: new HtmlAttributes(['target' => '_blank', 'rel' => 'noopener']))->render() . '
                    </div>
                </div>';
        }
    }
}

if ('' != $error) {
    echo Message::error($error);
    $error = '';
}
if ('' != $success) {
    echo Message::success($success);
    $success = '';
}

$openerLink = '';
if ('' !== $picker) {
    $openerLink = (string) new Action(new Translatable('pool_file_get'), icon: IconName::Pick, primary: true, attributes: new HtmlAttributes([
        'data-effect' => 'multiple' === $picker ? 'flash' : null,
        'data-rex-pick' => $fname,
        'data-rex-pick-label' => $gf->getStringValue('title'),
    ]))->render();

    $openerLink = ' | ' . $openerLink;
}

$sidebar = Extension::dispatch(new MediaDetailSidebar($media, $sidebar));
if ('' !== $sidebar) {
    $sidebar = '<div class="rex-mediapool-preview">' . $sidebar . '</div>';
}

if ($TPERM) {
    $panel = '';

    $catsSel = new SelectInput(
        'rex_file_category',
        new MediaCategoryChoices(root: true)->choices(),
        (string) $rexFileCategory,
        'rex-mediapool-category',
        search: true,
    );

    $formElements = [];

    $e = [];
    $e['label'] = '<label for="rex-mediapool-title">' . I18n::msg('pool_file_title') . '</label>';
    $e['field'] = '<input class="rex-input" type="text" id="rex-mediapool-title" name="ftitle" value="' . escape($ftitle) . '" />';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label for="rex-mediapool-category">' . I18n::msg('pool_file_category') . '</label>';
    $e['field'] = $catsSel->render();
    $formElements[] = $e;

    $fragment = new Fragment();
    $fragment->setVar('elements', $formElements, false);
    $panel .= $fragment->parse('core/form/form.php');

    $meta ??= new MetaForm(new MetaContext(MetaEntity::Media, $media, mediaCategory: $rexFileCategory > 0 ? MediaCategory::get($rexFileCategory) : null));
    $panel .= $meta->render();
    $panel .= Extension::dispatch(new MediaFormEdit($media));

    // the facts about the file that cannot be edited are shown next to the form, below the preview
    $formElements = [];

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_filename') . '</label>';
    $e['field'] = '<p class="rex-field-value rex-u-word-break"><a href="' . Url::media($encodedFname) . '">' . escape($fname) . '</a> <span class="rex-u-text-muted">' . $ffileSize . '</span></p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_last_update') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . Formatter::intlDateTime($gf->getDateTimeValue('updatedate')) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('updated_by') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . escape($gf->getStringValue('updateuser')) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_created') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . Formatter::intlDateTime($gf->getDateTimeValue('createdate')) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('created_by') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . escape($gf->getStringValue('createuser')) . '</p>';
    $formElements[] = $e;

    $fragment->setVar('elements', $formElements, false);
    $sidebar .= $addExtInfo . $fragment->parse('core/form/form.php');

    $formElements = [];

    $e = [];
    $e['label'] = '<label for="rex-mediapool-file-new">' . I18n::msg('pool_file_exchange') . '</label>';
    $e['field'] = View::mediaPoolDropzone('<input type="file" id="rex-mediapool-file-new" name="file_new" />', false);
    $formElements[] = $e;

    $fragment = new Fragment();
    $fragment->setVar('elements', $formElements, false);
    $panel .= $fragment->parse('core/form/form.php');

    $formElements = [];

    $e = [];
    $e['field'] = (string) new Button(new Translatable('pool_file_update'), variant: ButtonVariant::Primary, type: 'submit', attributes: new HtmlAttributes([
        'data-rex-submit-shortcut' => true,
        'name' => 'btn_update',
        'value' => '1',
    ]))->render();
    $formElements[] = $e;
    $e = [];
    $e['field'] = (string) new Button(new Translatable('delete'), icon: IconName::Delete, variant: ButtonVariant::Danger, confirm: I18n::rawMsg('delete') . ' ?', type: 'submit', attributes: new HtmlAttributes([
        'name' => 'btn_delete',
        'value' => '1',
    ]))->render();
    $formElements[] = $e;

    $fragment = new Fragment();
    $fragment->setVar('elements', $formElements, false);
    $buttons = $fragment->parse('core/form/submit.php');

    // the fields on the left, the preview (with the focus point picker) and the facts about the file on the right
    $panel = (string) new Grid([
        new GridColumn(Html::raw($panel), [new GridColumnRule(Breakpoint::Sm, width: 7)]),
        new GridColumn(Html::raw($sidebar), [new GridColumnRule(Breakpoint::Sm, width: 5)]),
    ])->render();

    $body = '
        <form action="' . Url::currentBackendPage() . '" method="post" enctype="multipart/form-data">
            ' . $csrf->getHiddenField() . '
            <input type="hidden" name="file_id" value="' . $fileId . '" />
            ' . $argFields . '
            ' . $panel . '
            ' . $buttons . '
        </form>';

    $fragment = new Fragment();
    $fragment->setVar('class', 'edit', false);
    $fragment->setVar('title', I18n::msg('pool_file_edit') . $openerLink, false);
    $fragment->setVar('options', $toolbar, false);
    $fragment->setVar('body', $body, false);
    $content = $fragment->parse('core/page/section.php');

    echo $content;
} else {
    $panel = '';

    $catname = I18n::msg('pool_kats_no');
    $Cat = MediaCategory::get($rexFileCategory);
    if ($Cat) {
        $catname = $Cat->name;
    }

    $ftitle .= ' [' . $fileId . ']';
    $catname .= ' [' . $rexFileCategory . ']';

    $formElements = [];

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_file_title') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . escape($ftitle) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_file_category') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . escape($catname) . '</p>';
    $formElements[] = $e;

    $fragment = new Fragment();
    $fragment->setVar('elements', $formElements, false);
    $panel .= $fragment->parse('core/form/form.php');

    $formElements = [];

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_filename') . '</label>';
    $e['field'] = '<p class="rex-field-value"><a href="' . Url::media($encodedFname) . '">' . escape($fname) . '</a>  <span class="rex-u-text-muted">' . $ffileSize . '</span></p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_last_update') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . Formatter::intlDateTime($gf->getDateTimeValue('updatedate')) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('updated_by') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . escape($gf->getStringValue('updateuser')) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('pool_created') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . Formatter::intlDateTime($gf->getDateTimeValue('createdate')) . '</p>';
    $formElements[] = $e;

    $e = [];
    $e['label'] = '<label>' . I18n::msg('created_by') . '</label>';
    $e['field'] = '<p class="rex-field-value">' . escape($gf->getStringValue('createuser')) . '</p>';
    $formElements[] = $e;

    $fragment->setVar('elements', $formElements, false);
    $sidebar .= $fragment->parse('core/form/form.php');

    // the fields on the left, the preview (with the focus point picker) and the facts about the file on the right
    $panel = (string) new Grid([
        new GridColumn(Html::raw($panel), [new GridColumnRule(Breakpoint::Sm, width: 7)]),
        new GridColumn(Html::raw($sidebar), [new GridColumnRule(Breakpoint::Sm, width: 5)]),
    ])->render();

    $fragment = new Fragment();
    $fragment->setVar('title', I18n::msg('pool_file_details') . $openerLink, false);
    $fragment->setVar('options', $toolbar, false);
    $fragment->setVar('body', $panel, false);
    $content = $fragment->parse('core/page/section.php');

    echo $content;
}
