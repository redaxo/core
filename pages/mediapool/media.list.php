<?php

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Http\Context;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaManager\MediaManager;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaListFunctions;
use Redaxo\Core\MediaPool\ExtensionPoint\MediaListThumbnail;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaCategoryChoices;
use Redaxo\Core\MediaPool\MediaCategoryTree;
use Redaxo\Core\MediaPool\MediaHandler;
use Redaxo\Core\MediaPool\MediaKind;
use Redaxo\Core\MediaPool\MediaListSort;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\Util\Pager;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Badge;
use Redaxo\Core\View\Component\Breakpoint;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonToolbar;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Grid;
use Redaxo\Core\View\Component\GridColumn;
use Redaxo\Core\View\Component\GridColumnRule;
use Redaxo\Core\View\Component\GridGap;
use Redaxo\Core\View\Component\GridLayoutTiles;
use Redaxo\Core\View\Component\GridTileSize;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\InputGroup;
use Redaxo\Core\View\Component\Pagination;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\SegmentedControl;
use Redaxo\Core\View\Component\SegmentedControlItem;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableCell;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Component\TableRow;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

assert(isset($rexFileCategory) && is_int($rexFileCategory));
assert(isset($picker) && is_string($picker));
assert(isset($argFields) && is_string($argFields));
assert(isset($toolbar) && is_string($toolbar));
/** @var string $languageSwitch */
$languageSwitch ??= '';
/** @psalm-suppress RedundantCondition */
assert(isset($mediaSort) && $mediaSort instanceof MediaListSort);
assert(isset($rexFileCategoryName) && is_string($rexFileCategoryName));
/** @psalm-suppress RedundantCondition */
assert(isset($csrf) && $csrf instanceof CsrfToken);
/** @psalm-suppress RedundantCondition */
assert(isset($mediaKindValue) && is_string($mediaKindValue));
/** @psalm-suppress RedundantCondition */
assert(isset($mediaAll) && is_bool($mediaAll));
/** @psalm-suppress RedundantCondition */
assert(isset($mediaView) && is_string($mediaView));

// defaults for globals passed in from index.php
if (!isset($success)) {
    $success = '';
}
if (!isset($error)) {
    $error = '';
}

/** @var array{types?: string, picker?: string, language?: int, media_filter?: array<string, string>} $argUrl */
$argUrl ??= [];
/** @var array<string, string> $mediaFilter */
$mediaFilter ??= [];

$mediaMethod = Request::request('media_method', 'string');

$perm = Core::requireUser()->getComplexPerm('media');
$hasCategoryPerm = $perm->hasCategoryPerm($rexFileCategory);

if ($hasCategoryPerm && 'updatecat_selectedmedia' == $mediaMethod) {
    if (!$csrf->isValid()) {
        $error = I18n::msg('csrf_token_invalid');
    } else {
        $selectedmedia = Request::post('selectedmedia', 'array');
        if (isset($selectedmedia[0]) && '' != $selectedmedia[0]) {
            $error = [];
            $success = [];

            $countMoved = 0;
            foreach ($selectedmedia as $fileName) {
                $fileName = (string) $fileName;
                $media = Media::get($fileName);

                if (!$media) {
                    $error[] = I18n::msg('pool_file_not_found', $fileName);

                    continue;
                }

                // the target category is already covered by $hasCategoryPerm
                if (!$perm->hasCategoryPerm($media->categoryId)) {
                    $error[] = I18n::msg('no_rights_to_this_function');

                    continue;
                }

                try {
                    MediaHandler::edit($fileName, Language::getCurrentId(), ['category_id' => $rexFileCategory ?: null]);
                    ++$countMoved;
                } catch (UserMessageException $e) {
                    $error[] = $e->getMessage();
                }
            }

            if ($countMoved) {
                $success[] = I18n::msg('pool_selectedmedia_moved');
            }
        } else {
            $error = I18n::msg('pool_selectedmedia_error');
        }
    }
}

if ($hasCategoryPerm && 'delete_selectedmedia' == $mediaMethod) {
    if (!$csrf->isValid()) {
        $error = I18n::msg('csrf_token_invalid');
    } else {
        $selectedmedia = Request::post('selectedmedia', 'array');
        if (0 != count($selectedmedia)) {
            $error = [];
            $success = [];

            $countDeleted = 0;
            foreach ($selectedmedia as $filename) {
                $media = Media::get($filename);
                if ($media) {
                    if ($perm->hasCategoryPerm($media->categoryId)) {
                        try {
                            MediaHandler::delete($filename);
                            ++$countDeleted;
                        } catch (UserMessageException $e) {
                            $error[] = $e->getMessage();
                        }
                    } else {
                        $error[] = I18n::msg('no_rights_to_this_function');
                    }
                } else {
                    $error[] = I18n::msg('pool_file_not_found', $filename);
                }
            }
            if ($countDeleted) {
                $success[] = I18n::msg('pool_files_deleted', $countDeleted);
            }
        } else {
            $error = I18n::msg('pool_selectedmedia_error');
        }
    }
}

// the category to move the selected media to, labeled by the text in front of it
$catsSel = new SelectInput(
    'rex_file_category',
    new MediaCategoryChoices(root: true)->choices(),
    (string) $rexFileCategory,
    'rex-mediapool-move-category',
    search: true,
    attributes: new HtmlAttributes(['aria-label' => I18n::rawMsg('pool_changecat_selectedmedia_prefix') . ' … ' . I18n::rawMsg('pool_changecat_selectedmedia_suffix')]),
);

if ($error) {
    if (is_array($error)) {
        $error = implode('<br />', $error);
    }

    echo Message::error($error);
    $error = '';
}

if ($success) {
    if (is_array($success)) {
        $success = implode('<br />', $success);
    }

    echo Message::success($success);
    $success = '';
}

if (!empty($argUrl['types'])) {
    echo Message::info(I18n::msg('pool_file_filter') . ' <code>' . escape($argUrl['types']) . '</code>');
}

// adding and editing media and the categories open in a modal above the list
$modalLink = new HtmlAttributes(['data-rex-overlay' => 'modal']);

// ----- filter
// starting with the filters of extensions (see MediaListFilter), their keys differ from those of the core
$filter = $mediaFilter;

$mediaName = Request::request('media_name', 'string');
if ($mediaAll) {
    // no restriction to a category
} elseif ('' !== $mediaName && 0 !== $rexFileCategory) {
    $filter['category_id_path'] = $rexFileCategory;
} else {
    $filter['category_id'] = $rexFileCategory ?: null;
}

if ('' !== $mediaName) {
    $filter['term'] = $mediaName;
}

if (isset($argUrl['types'])) {
    $filter['types'] = explode(',', $argUrl['types']);
}

$kindCounts = MediaHandler::countKinds($filter);

if (null !== $mediaKind = MediaKind::tryFrom($mediaKindValue)) {
    $filter['kind'] = $mediaKind;
}

$context = new Context([
    'page' => Controller::getCurrentPage(),
    'rex_file_category' => $rexFileCategory,
    'media_name' => $mediaName,
    'media_kind' => $mediaKindValue,
    ...$argUrl,
]);

// a search within a category can be widened to all categories
if ('' !== $mediaName && !$mediaAll) {
    echo Message::info(
        I18n::msg(0 === $rexFileCategory ? 'pool_search_scope_root' : 'pool_search_scope', $rexFileCategoryName)
        . ' <a href="' . $context->getUrl(['rex_file_category' => 0, 'media_all' => 1]) . '">' . I18n::msg('pool_search_all_categories') . '</a>',
    );
}

$pager = new Pager();

$items = MediaHandler::getList($filter, $mediaSort->orderBy(), $pager);

// ----- kinds and views
$kindItems = [new SegmentedControlItem(
    Html::raw(I18n::msg('pool_kind_all') . ' ' . (string) new Badge((string) array_sum($kindCounts))->render()),
    $context->getUrl(['media_kind' => '']),
    null === $mediaKind,
)];
foreach (MediaKind::cases() as $kind) {
    $kindItems[] = new SegmentedControlItem(
        Html::raw(I18n::msg('pool_kind_' . $kind->value) . ' ' . (string) new Badge((string) $kindCounts[$kind->value])->render()),
        $context->getUrl(['media_kind' => $kind->value]),
        $kind === $mediaKind,
    );
}

$views = new SegmentedControl(I18n::rawMsg('pool_view'), [
    new SegmentedControlItem(Html::raw((string) new Icon(IconName::ViewList)->render() . ' ' . I18n::msg('pool_view_list')), $context->getUrl(['media_view' => 'list']), 'list' === $mediaView),
    new SegmentedControlItem(Html::raw((string) new Icon(IconName::ViewMedia)->render() . ' ' . I18n::msg('pool_view_tiles')), $context->getUrl(['media_view' => 'tiles']), 'tiles' === $mediaView),
]);

$filterBar = '
<div class="rex-mediapool-filter">
    ' . (string) new SegmentedControl(I18n::rawMsg('pool_kind'), $kindItems)->render() . '
</div>';

// search, sort order and view above the whole list, the language switch on the right
$listToolbar = '
<div class="rex-mediapool-toolbar">
    <div class="rex-mediapool-toolbar-tools">' . $toolbar . (string) $views->render() . '</div>
    ' . $languageSwitch . '
</div>';

$panel = (string) new Pagination($pager, $context)->render();

// deletefilelist und cat change
$panel .= '
<form action="' . Url::currentBackendPage() . '" method="post" enctype="multipart/form-data">
    <fieldset>
        ' . $csrf->getHiddenField() . '
        ' . $argFields;

// ----- move, delete and get selected items
$selection = '';
if ($hasCategoryPerm) {
    $filecat = Sql::factory();
    $filecat->setQuery('SELECT * FROM rex_media_category ORDER BY name ASC LIMIT 1');

    $field = '';
    if ($filecat->getRows() > 0) {
        $field .= '<div class="rex-truncate-dropdown">' . (string) new InputGroup([
            new Translatable('pool_changecat_selectedmedia_prefix'),
            $catsSel,
            new Button(new Translatable('pool_changecat_selectedmedia_suffix'), icon: IconName::Move, type: 'submit', attributes: new HtmlAttributes([
                'name' => 'media_method',
                'value' => 'updatecat_selectedmedia',
            ])),
        ])->render() . '</div>';
    }

    $buttons = [
        new Button(new Translatable('pool_delete_selectedmedia'), icon: IconName::Delete, variant: ButtonVariant::Danger, size: ButtonSize::Small, confirm: I18n::rawMsg('delete') . ' ?', type: 'submit', attributes: new HtmlAttributes([
            'name' => 'media_method',
            'value' => 'delete_selectedmedia',
        ])),
    ];
    if ('multiple' === $picker) {
        $buttons[] = new Button(new Translatable('pool_get_selectedmedia'), icon: IconName::Add, variant: ButtonVariant::Primary, size: ButtonSize::Small, attributes: new HtmlAttributes(['data-rex-pick-checked' => 'selectedmedia[]']));
    }

    $actionButtons = implode(' ', array_map(static fn (Button $button): string => (string) $button->render(), $buttons));

    // the actions for the selected media form a named group next to the checkbox selecting all
    $selection = '
        <div class="rex-button-toolbar" data-spacing="wide">
            <label for="rex-mediapool-select-all">' . I18n::msg('pool_select_all') . '</label>
            <div class="rex-button-toolbar" role="group" aria-labelledby="rex-mediapool-selected">
                <strong id="rex-mediapool-selected">' . I18n::msg('pool_selectedmedia') . '</strong>
                ' . $field . '
                <div data-align="end">' . $actionButtons . '</div>
            </div>
        </div>';
}
$selectAll = '<input type="checkbox" id="rex-mediapool-select-all" data-rex-check-all="selectedmedia[]" />';

$rows = [];
$tiles = [];
foreach ($items as $media) {
    $alt = escape($media->title);
    $desc = '<p>' . escape(strip_tags((string) $media->getValue('description'))) . '</p>';
    $fileExt = File::extension($media->fileName);
    $buster = $media->updateDate;

    // the preview of the tiles is larger than the thumbnail of the list
    $tilePreview = null;
    if (!is_file(Path::media($media->fileName))) {
        $thumbnail = '<i class="rex-mime rex-mime-error" title="' . I18n::msg('pool_file_does_not_exist') . '" role="img"></i><span class="rex-u-visually-hidden">' . $media->fileName . '</span>';
    } else {
        $thumbnail = '<i class="rex-mime rex-mime-' . escape($fileExt) . '" title="' . $alt . '" data-extension="' . $fileExt . '" role="img"></i><span class="rex-u-visually-hidden">' . $media->fileName . '</span>';

        if ('svg' === $fileExt) {
            // SVG is rendered by the browser directly, no image driver involved
            $thumbnail = '<img class="rex-thumbnail" src="' . escape(Url::media($media->fileName) . '?buster=' . $buster) . '" width="80" height="80" alt="' . $alt . '" title="' . $alt . '" loading="lazy" />';
            $tilePreview = '<img src="' . escape(Url::media($media->fileName) . '?buster=' . $buster) . '" alt="' . $alt . '" loading="lazy" />';
        } elseif (MediaManager::canPreview($fileExt)) {
            // a rasterised preview can be produced (image formats always, plus e.g. PDF when the driver supports it)
            $thumbnail = '<img class="rex-thumbnail" src="' . escape(MediaManager::getUrl('rex_media_small', $media->fileName, $buster)) . '" width="100" alt="' . $alt . '" title="' . $alt . '" loading="lazy" />';
            $tilePreview = '<img src="' . escape(MediaManager::getUrl('rex_media_medium', $media->fileName, $buster)) . '" alt="' . $alt . '" loading="lazy" />';
        }
    }

    $thumbnail = Extension::dispatch(new MediaListThumbnail($media, $thumbnail));

    $openerLink = '';
    if ('' !== $picker) {
        $openerLink = (string) new Action(new Translatable('pool_file_get'), icon: IconName::Pick, primary: true, attributes: new HtmlAttributes([
            'data-effect' => 'multiple' === $picker ? 'flash' : null,
            'data-rex-pick' => $media->fileName,
            'data-rex-pick-label' => $media->title,
        ]))->render();
    }

    // outside of a single category the media come from several ones
    $category = $mediaAll || '' !== $mediaName
        ? '<p class="rex-u-text-muted">' . (string) new Icon(IconName::MediaCategory)->render() . ' ' . escape($media->getCategory()->name ?? I18n::rawMsg('pool_kats_no')) . '</p>'
        : '';

    $ilink = Url::currentBackendPage(array_merge(['file_id' => $media->id, 'rex_file_category' => $rexFileCategory], $argUrl));

    // the search may list media from categories the user has no permission for
    $editable = $perm->hasCategoryPerm($media->categoryId);
    $checkbox = $hasCategoryPerm && $editable
        ? '<input type="checkbox" name="selectedmedia[]" value="' . $media->fileName . '" aria-label="' . escape($media->fileName) . '" />'
        : null;

    // the "pick" button of the picker comes first, the EP may add further buttons
    $functions = '<div class="rex-actions">'
        . Extension::dispatch(new MediaListFunctions($media, $openerLink))
        . (string) new Action(new Translatable($editable ? 'edit' : 'view'), $ilink, $editable ? IconName::Edit : IconName::View, attributes: $modalLink)->render()
        . '</div>';

    if ('tiles' === $mediaView) {
        $tiles[] = Html::raw('
            <article class="rex-media-tile">
                <a class="rex-media-tile-preview" href="' . $ilink . '" data-rex-overlay="modal" tabindex="-1" aria-hidden="true">' . ($tilePreview ?? $thumbnail) . '</a>
                <div class="rex-media-tile-body">
                    <h3 class="rex-media-tile-title">' . ($checkbox ?? '') . '<a href="' . $ilink . '" data-rex-overlay="modal">' . escape('' === $media->title ? $media->fileName : $media->title) . '</a></h3>
                    <p class="rex-u-text-muted rex-u-word-break">' . escape($media->fileName) . ' · ' . Formatter::bytes($media->size) . '</p>
                    ' . $category . '
                    ' . $functions . '
                </div>
            </article>');

        continue;
    }

    $rows[] = [
        'select' => null === $checkbox ? null : Html::raw($checkbox),
        'thumbnail' => Html::raw('<a href="' . $ilink . '" data-rex-overlay="modal">' . $thumbnail . '</a>'),
        'info' => Html::raw('
                        <h3><a class="rex-u-link-expanded" href="' . $ilink . '" data-rex-overlay="modal">' . escape($media->title) . '</a></h3>
                        ' . $desc . '
                        <p>' . escape($media->fileName) . ' <span class="rex-u-text-muted">' . Formatter::bytes($media->size) . '</span></p>
                        ' . $category . '
                    '),
        'updated' => Html::raw('<p>' . Formatter::intlDateTime($media->updateDate) . '</p><p class="rex-u-text-muted">' . escape($media->updateUser) . '</p>'),
        'functions' => Html::raw($functions),
    ];
}

if ('tiles' === $mediaView) {
    $panel .= [] === $tiles
        ? '<p class="rex-mediapool-empty">' . I18n::msg('pool_nomediafound') . '</p>'
        : '<div class="rex-mediapool-tiles">' . (string) new Grid($tiles, new GridLayoutTiles(GridTileSize::Small), GridGap::Small)->render() . '</div>';

    if ('' !== $selection) {
        $panel .= '<div class="rex-mediapool-selection">' . $selectAll . $selection . '</div>';
    }
} else {
    if (0 == $pager->getRowCount()) {
        $rows[] = new TableRow([new TableCell(null), new TableCell(new Translatable('pool_nomediafound'), 4)]);
    }

    $footer = '' === $selection ? '' : '
                <tr>
                    <td class="rex-table-icon">' . $selectAll . '</td>
                    <td colspan="4">' . $selection . '</td>
                </tr>';

    $wordBreak = new HtmlAttributes(['class' => ['rex-u-word-break']]);
    $panel .= (string) new Table(
        [
            TableColumn::forKey(null, 'select', TableColumnType::Icon),
            TableColumn::forKey(new Translatable('pool_file_thumbnail'), 'thumbnail', TableColumnType::Thumbnail, $wordBreak),
            TableColumn::forKey(I18n::rawMsg('pool_file_info') . ' / ' . I18n::rawMsg('pool_file_description'), 'info', attributes: $wordBreak, title: I18n::rawMsg('pool_file_info')),
            TableColumn::forKey(new Translatable('pool_last_update'), 'updated'),
            TableColumn::forKey(new Translatable('pool_file_functions'), 'functions', TableColumnType::Action),
        ],
        $rows,
        footer: Html::raw($footer),
        stickyFooter: true,
        attributes: new HtmlAttributes(['data-hover' => true]),
    )->render();
}

$panel .= '
    </fieldset>
</form>';

$title = $mediaAll ? I18n::msg('pool_all_media') : escape($rexFileCategoryName);
$addMedia = new Button(new Translatable('pool_file_insert'), Url::backendPage('mediapool/upload', $argUrl), IconName::AddMedia, accesskey: 'add', attributes: $modalLink);

$main = new Section(
    title: Html::raw($title . ' <small class="rex-u-text-muted">' . (1 === $pager->getRowCount() ? I18n::msg('pool_result_count_one') : I18n::msg('pool_result_count', (string) $pager->getRowCount())) . '</small>'),
    content: Html::raw($panel),
    options: new ButtonToolbar([$addMedia]),
    header: Html::raw($filterBar),
);

$categories = new Section(
    title: new Translatable('pool_kats'),
    content: Html::raw(new MediaCategoryTree($context, $mediaAll ? null : $rexFileCategory)->render()),
    options: Controller::getPageObject('mediapool/structure')?->checkPermission(Core::requireUser())
        ? new Button(new Translatable('pool_cat_list'), Url::backendPage('mediapool/structure', $argUrl), IconName::Edit, size: ButtonSize::Small, hiddenLabel: true, attributes: $modalLink)->render()
        : '',
);

echo $listToolbar;

echo new Grid([
    new GridColumn($categories, [new GridColumnRule(Breakpoint::Lg, width: 3)]),
    new GridColumn($main, [new GridColumnRule(Breakpoint::Lg, width: 9)]),
])->render();
