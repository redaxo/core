<?php

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Http\Context;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Session;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaListFilterControls;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaListToolbar;
use Redaxo\Core\MediaPool\MediaCategory;
use Redaxo\Core\MediaPool\MediaKind;
use Redaxo\Core\MediaPool\MediaListSort;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\InputGroup;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\View;

assert(isset($rexFileCategory) && is_int($rexFileCategory));
assert(isset($argFields) && is_string($argFields));
assert(isset($fileId) && is_int($fileId));
assert(isset($modal) && is_bool($modal));
$success ??= '';
$error ??= '';
assert(is_string($success) && is_string($error));

/** @var array{types?: string, picker?: string, language?: int, media_filter?: array<string, string>} $argUrl */
$argUrl ??= [];
/** @var array<string, string> $mediaFilter */
$mediaFilter ??= [];

$subpage = Controller::getCurrentPagePart(2);

$mediaName = Request::request('media_name', 'string');
$mediaKind = MediaKind::tryFrom(Request::request('media_kind', 'string'));
$mediaKindValue = null === $mediaKind ? '' : $mediaKind->value;

// the sort order is kept for the session, like the category
$session = Session::start();
$mediaSort = MediaListSort::tryFrom(Request::request('media_sort', 'string', (string) $session->get('media[sort]', '')))
    ?? MediaListSort::Updated;
$session->set('media[sort]', $mediaSort->value);
$csrf = CsrfToken::factory('mediapool');

// the list shows either all media or those of the current category; kept for the session, like the category
$mediaAll = Request::request('media_all', 'int', -1);
$mediaAll = -1 === $mediaAll ? (bool) $session->get('media[all]', true) : 1 === $mediaAll;
$session->set('media[all]', $mediaAll);

$mediaView = Request::request('media_view', 'string', (string) $session->get('media[view]', ''));
$mediaView = 'tiles' === $mediaView ? 'tiles' : 'list';
$session->set('media[view]', $mediaView);

// *************************************** SEARCH AND SORT ORDER

$sortChoices = [];
foreach (MediaListSort::cases() as $sort) {
    $sortChoices[$sort->value] = $sort->label();
}
$selSort = new SelectInput(
    'media_sort',
    $sortChoices,
    $mediaSort->value,
    'rex-mediapool-sort',
    attributes: new HtmlAttributes(['data-rex-autosubmit' => true, 'aria-label' => I18n::rawMsg('pool_sort')]),
);

$searchGroup = new InputGroup([
    new Input('media_name', $mediaName, 'be_search-media-name', attributes: new HtmlAttributes([
        'placeholder' => I18n::rawMsg('pool_search_placeholder'),
        'aria-label' => I18n::rawMsg('pool_search'),
    ])),
    new Button(new Translatable('pool_search'), icon: IconName::Search, hiddenLabel: true, type: 'submit'),
], search: true);

$toolbar = '
<form class="rex-mediapool-search" action="' . Url::currentBackendPage() . '" method="get">
    <!-- a GET form replaces the query of its action, which the overlay needs to keep the search inside -->
    <input type="hidden" name="page" value="mediapool/media" />
    ' . $argFields . '
    <input type="hidden" name="media_kind" value="' . $mediaKindValue . '" />
    ' . (string) $searchGroup->render() . '
    ' . (string) $selSort->render() . '
    ' . Extension::dispatch(new MediaListFilterControls($mediaFilter)) . '
</form>';

$context = new Context([
    'page' => Controller::getCurrentPage(),
]);

// title and translatable meta fields are edited per language; the wrapper keeps the floated switch out of the
// section header that follows
$languageSwitch = View::languageSwitch(new Context([
    'page' => Controller::getCurrentPage(),
    'rex_file_category' => $rexFileCategory,
    ...($fileId ? ['file_id' => $fileId] : []),
    ...('' !== $mediaName ? ['media_name' => $mediaName] : []),
    ...('' !== $mediaKindValue ? ['media_kind' => $mediaKindValue] : []),
    ...$argUrl,
    'language' => Language::getCurrentId(),
]));
// the list shows the switch in its toolbar, next to the search
if ('' !== $languageSwitch && $fileId && !$modal) {
    echo '<div class="rex-u-clearfix">' . $languageSwitch . '</div>';
}

// a modal shows a single medium: the search belongs to the list below, the language switch moves into the header
$toolbar = $modal ? $languageSwitch : Extension::dispatch(new MediaListToolbar($subpage, $rexFileCategory > 0 ? MediaCategory::get($rexFileCategory) : null, $toolbar));

// *************************************** Subpage: Media

if ($fileId) {
    // in a modal the header of the form holds the language switch; opened directly, the switch is shown above
    // the form and the search stays with the list
    $listToolbar = $toolbar;
    if (!$modal) {
        $toolbar = '';
    }

    require __DIR__ . '/media.detail.php';

    // after deleting the medium the list follows
    $toolbar = $listToolbar;
}

// *************************************** SUBPAGE: "" -> MEDIEN ANZEIGEN

if (!$fileId && $modal) {
    // the modal is done (medium added or deleted): the overlay closes and the list below loads this URL
    $doneUrl = Url::backendPage('mediapool/media', array_filter([
        ...array_diff_key($argUrl, ['modal' => 1]),
        'info' => '' !== $success ? $success : Request::request('info', 'string'),
        'warning' => '' !== $error ? $error : Request::request('warning', 'string'),
        'picked' => Request::request('picked', 'array[string]'),
    ], static fn ($value) => '' !== $value && [] !== $value));
    echo '<div hidden ' . new HtmlAttributes(['data-rex-overlay-done' => $doneUrl])->toString() . '></div>';

    return;
}

if (!$fileId) {
    require __DIR__ . '/media.list.php';
}
