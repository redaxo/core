<?php

use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\MediaPool\MediaCategory;
use Redaxo\Core\MediaPool\MediaCategoryHandler;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonToolbar;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\Renderable;

use function Redaxo\Core\View\escape;

assert(isset($PERMALL) && is_bool($PERMALL));
assert(isset($argFields) && is_string($argFields));
assert(isset($argUrl) && is_array($argUrl));

// defaults for globals passed in from index.php
if (!isset($success)) {
    $success = '';
}
if (!isset($error)) {
    $error = '';
}

// *************************************** SUBPAGE: KATEGORIEN

$mediaMethod = Request::request('media_method', 'string');
$csrf = CsrfToken::factory('mediapool_structure');

if ($PERMALL) {
    $editId = Request::request('edit_id', 'int');

    if (in_array($mediaMethod, ['edit_file_cat', 'delete_file_cat', 'add_file_cat'])) {
        if (!$csrf->isValid()) {
            $error = I18n::msg('csrf_token_invalid');
        } else {
            try {
                if ('edit_file_cat' == $mediaMethod) {
                    $category = MediaCategoryHandler::edit($editId, ['name' => Request::request('cat_name', 'string')]);
                    $success = I18n::msg('pool_kat_updated', $category->name);
                } elseif ('delete_file_cat' == $mediaMethod) {
                    MediaCategoryHandler::delete($editId);
                    $success = I18n::msg('pool_kat_deleted');
                } elseif ('add_file_cat' == $mediaMethod) {
                    $category = MediaCategoryHandler::add([
                        'parent_id' => Request::request('cat_id', 'int') ?: null,
                        'name' => Request::request('catname', 'string'),
                    ]);
                    $success = I18n::msg('pool_kat_saved', $category->name);
                }
            } catch (UserMessageException $e) {
                $error = $e->getMessage();
            }
        }
    }

    $link = Url::currentBackendPage(array_merge($argUrl, ['cat_id' => '']));

    $breadcrumb = [];

    $n = [];
    $n['title'] = I18n::msg('pool_kat_start');
    $n['href'] = $link . '0';
    $breadcrumb[] = $n;

    $catId = Request::request('cat_id', 'int');
    $category = $catId ? MediaCategory::get($catId) : null;
    if (!$category) {
        $OOCats = MediaCategory::getRootCategories();
        $catId = 0;
    } else {
        $OOCats = $category->getChildren();

        foreach ($category->getParentTree() as $parent) {
            $n = [];
            $n['title'] = escape($parent->name);
            $n['href'] = $link . $parent->id;
            $breadcrumb[] = $n;
        }
        $n = [];
        $n['title'] = escape($category->name);
        $n['href'] = $link . $catId;
        $breadcrumb[] = $n;
    }

    $fragment = new Fragment();
    $fragment->setVar('title', I18n::msg('pool_kat_path'), false);
    $fragment->setVar('items', $breadcrumb, false);
    echo $fragment->parse('core/navigations/breadcrumb.php');

    if ('' != $error) {
        echo Message::error($error);
        $error = '';
    }
    if ('' != $success) {
        echo Message::info($success);
        $success = '';
    }

    // the category being added or edited is a form
    $form = static fn (?MediaCategory $category): bool => null === $category ? 'add_cat' == $mediaMethod : 'update_file_cat' == $mediaMethod && $editId == $category->id;

    $categoryIcon = (string) new Icon(IconName::MediaCategory)->render();
    // save and cancel of a form row
    $formActions = static fn (string $label): ButtonToolbar => new ButtonToolbar([
        new Button($label, variant: ButtonVariant::Primary, size: ButtonSize::Small, accesskey: 'save', type: 'submit'),
        new Button(new Translatable('form_abort'), $link . $catId, variant: ButtonVariant::Quiet, size: ButtonSize::Small),
    ]);

    $table = (string) new Table([
        new TableColumn(new Translatable('id'), static fn (?MediaCategory $category): int|string => $category->id ?? '-', TableColumnType::Id),
        new TableColumn(new Translatable('pool_kat_name'), static fn (?MediaCategory $category): Html => match (true) {
            null === $category => Html::raw('<input class="rex-input" type="text" name="catname" value="" aria-label="' . I18n::msg('pool_kat_name') . '" autofocus />'),
            $form($category) => Html::raw('<input class="rex-input" type="text" name="cat_name" value="' . escape($category->name) . '" aria-label="' . I18n::msg('pool_kat_name') . '" autofocus />'),
            default => Html::raw('<a class="rex-u-link-expanded" href="' . $link . $category->id . '">' . $categoryIcon . ' ' . escape($category->name) . '</a>'),
        }),
        new TableColumn(new Translatable('actions'), static function (?MediaCategory $category) use ($form, $formActions, $link, $catId, $editId, $csrf): Renderable {
            if (null === $category) {
                return $formActions(I18n::rawMsg('pool_kat_create'));
            }
            if ($form($category)) {
                return Html::raw('<input type="hidden" name="edit_id" value="' . $editId . '" />' . (string) $formActions(I18n::rawMsg('pool_kat_update'))->render());
            }
            return new Actions(
                [new Action(new Translatable('pool_kat_edit'), $link . $catId . '&media_method=update_file_cat&edit_id=' . $category->id, IconName::Edit)],
                [new Action(
                    new Translatable('pool_kat_delete'),
                    $link . $catId . '&media_method=delete_file_cat&edit_id=' . $category->id . '&' . http_build_query($csrf->getUrlParams()),
                    IconName::Delete,
                    danger: true,
                    confirm: I18n::rawMsg('delete') . ' ?',
                )],
            );
        }, TableColumnType::Action),
    ], [...$OOCats, ...('add_cat' == $mediaMethod ? [null] : [])],
        rowAttributes: static fn (?MediaCategory $category): HtmlAttributes => new HtmlAttributes(['class' => ['rex-u-mark' => null === $category || $form($category)]]),
        add: new Button(new Translatable('pool_kat_create'), $link . $catId . '&media_method=add_cat', IconName::AddMediaCategory, ButtonVariant::Insert, accesskey: 'add'),
        adding: 'add_cat' == $mediaMethod,
        attributes: new HtmlAttributes(['data-hover' => true]),
    )->render();

    $fragment = new Fragment();
    $fragment->setVar('title', I18n::msg('pool_kat_caption'), false);
    $fragment->setVar('content', $table, false);
    $content = $fragment->parse('core/page/section.php');

    if ('add_cat' == $mediaMethod || 'update_file_cat' == $mediaMethod) {
        $addMode = 'add_cat' == $mediaMethod;
        $method = $addMode ? 'add_file_cat' : 'edit_file_cat';

        $content = '
            <form action="' . Url::currentBackendPage() . '" method="post">
                ' . $csrf->getHiddenField() . '
                <fieldset>
                    <input type="hidden" name="media_method" value="' . $method . '" />
                    <input type="hidden" name="cat_id" value="' . $catId . '" />
                    ' . $argFields . '
                    ' . $content . '
                </fieldset>
            </form>
        </div>
        ';
    }

    echo $content;
}
