<?php

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Session;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\View;

use function Redaxo\Core\View\escape;

// -------------- Defaults
$subpage = Controller::getCurrentPagePart(2);
$func = Request::request('func', 'string');
$success = escape(Request::request('info', 'string'));
$error = escape(Request::request('warning', 'string'));
$types = Request::request('types', 'string');

$regex = '@&lt;(/?(?:b|i|code)|br ?/?)&gt;@i';
$success = preg_replace($regex, '<$1>', $success);
$error = preg_replace($regex, '<$1>', $error);

// -------------- Additional Args
$argUrl = [];
$argFields = '';
if ('' !== $types) {
    $argUrl['types'] = $types;
    $argFields .= '<input type="hidden" name="types" value="' . escape($types) . '" />' . "\n";
}
if (Language::count() > 1) {
    $argUrl['language'] = Language::getCurrentId();
    $argFields .= '<input type="hidden" name="language" value="' . Language::getCurrentId() . '" />' . "\n";
}

// ----- further filters of the media list (see MediaListFilter), kept in its links and forms like the arguments above
$mediaFilter = [];
foreach (Request::request('media_filter', 'array[string]') as $key => $value) {
    // the filters of the core have their own parameters
    if (is_string($key) && '' !== $value && !in_array($key, ['category_id', 'category_id_path', 'types', 'kind', 'term'], true)) {
        $mediaFilter[$key] = $value;
        $argFields .= '<input type="hidden" name="media_filter[' . escape($key) . ']" value="' . escape($value) . '" />' . "\n";
    }
}
if ($mediaFilter) {
    $argUrl['media_filter'] = $mediaFilter;
}

// ----- picker mode: the media pool runs in an overlay and hands the chosen media to its opener
$picker = Request::request('picker', 'string');
if (!in_array($picker, ['', 'single', 'multiple'], true)) {
    throw new InvalidArgumentException(sprintf('Invalid picker mode "%s".', $picker));
}
if ('' !== $picker) {
    $argUrl['picker'] = $picker;
    $argFields .= '<input type="hidden" name="picker" value="' . escape($picker) . '"/>' . "\n";
}

// ----- modal mode: the page runs in a modal overlay above the media list, which is reloaded once the modal is done
$modal = Request::request('modal', 'boolean');
if ($modal) {
    $argUrl['modal'] = 1;
    $argFields .= '<input type="hidden" name="modal" value="1"/>' . "\n";
}

// -------------- CatId in Session speichern
$fileId = Request::request('file_id', 'int');
$fileName = Request::request('file_name', 'string');
$rexFileCategory = Request::request('rex_file_category', 'int', -1);

if ('' != $fileName) {
    $sql = Sql::factory();
    $sql->setQuery('select * from rex_media where filename=?', [$fileName]);
    if (1 == $sql->getRows()) {
        $fileId = $sql->getIntValue('id');
        $rexFileCategory = $sql->getNullableIntValue('category_id') ?? 0;
    }
}

$session = Session::start();

if (-1 == $rexFileCategory) {
    $rexFileCategory = (int) $session->get('media[rex_file_category]', 0);
}

$gc = Sql::factory();
$gc->setQuery('SELECT * FROM rex_media_category WHERE id=?', [$rexFileCategory]);
if (1 != $gc->getRows()) {
    $rexFileCategory = 0;
    $rexFileCategoryName = I18n::msg('pool_kats_no');
} else {
    $rexFileCategoryName = $gc->getStringValue('name');
}

$session->set('media[rex_file_category]', $rexFileCategory);

// -------------- PERMS
$PERMALL = Core::requireUser()->getComplexPerm('media')->hasCategoryPerm(0);

// -------------- Header
// the pages besides the list open in modals above it, so there is no sub navigation; a modal is named after its page
$head = I18n::msg('pool_media');
if ($modal) {
    $head = match (true) {
        'upload' === $subpage => I18n::msg('pool_file_insert'),
        'structure' === $subpage => I18n::msg('pool_cat_list'),
        // media of categories the user has no permission for are shown read-only
        $fileId > 0 => I18n::msg(Core::requireUser()->getComplexPerm('media')->hasCategoryPerm(Media::forId($fileId)?->categoryId) ? 'pool_file_edit' : 'pool_file_details'),
        default => $head,
    };
}

echo View::title($head, '');

// opened directly instead of in a modal, the pages lead back to the list
if (!$modal && ('media' !== $subpage || $fileId > 0)) {
    echo '<p>' . (string) new Button(new Translatable('pool_file_list'), Url::backendPage('mediapool/media', $argUrl), IconName::Back)->render() . '</p>';
}

// -------------- Messages
if ('' != $success) {
    echo Message::info($success);
    $success = '';
}
if ('' != $error) {
    echo Message::error($error);
    $error = '';
}

// media just uploaded in picker mode are picked right away by the overlay
if ('' !== $picker) {
    foreach (Request::request('picked', 'array[string]') as $picked) {
        if (null !== $pickedMedia = Media::get($picked)) {
            echo '<div hidden data-rex-pick-auto ' . new HtmlAttributes(['data-rex-pick' => $pickedMedia->fileName, 'data-rex-pick-label' => $pickedMedia->title])->toString() . '></div>';
        }
    }
}

// -------------- Include Page
Controller::includeCurrentPageSubPath(compact('picker', 'modal', 'mediaFilter', 'argUrl', 'argFields', 'rexFileCategory', 'rexFileCategoryName', 'PERMALL', 'fileId', 'error', 'success'));
