<?php

use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\Content\ApiFunction\ArticleAdd;
use Redaxo\Core\Content\ApiFunction\ArticleDelete;
use Redaxo\Core\Content\ApiFunction\ArticleEdit;
use Redaxo\Core\Content\ApiFunction\ArticleStatusChange;
use Redaxo\Core\Content\ApiFunction\CategoryAdd;
use Redaxo\Core\Content\ApiFunction\CategoryDelete;
use Redaxo\Core\Content\ApiFunction\CategoryEdit;
use Redaxo\Core\Content\ApiFunction\CategoryStatusChange;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleHandler;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Content\ExtensionPoint\ArticleListOrder;
use Redaxo\Core\Content\ExtensionPoint\CategoryFormAdd;
use Redaxo\Core\Content\ExtensionPoint\CategoryFormButtons;
use Redaxo\Core\Content\ExtensionPoint\CategoryFormEdit;
use Redaxo\Core\Content\StructureContext;
use Redaxo\Core\Content\Template;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MetaInfo\MetaContext;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\Util\Pager;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Badge;
use Redaxo\Core\View\Component\BadgeVariant;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Icon;
use Redaxo\Core\View\Component\IconName;
use Redaxo\Core\View\Component\Pagination;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\StatusToggle;
use Redaxo\Core\View\Component\Table;
use Redaxo\Core\View\Component\TableCell;
use Redaxo\Core\View\Component\TableColumn;
use Redaxo\Core\View\Component\TableColumnType;
use Redaxo\Core\View\Component\TableRow;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\View;

use function Redaxo\Core\View\escape;

// A failed category submit keeps the form open, showing the submitted values and their errors.
$categoryApi = ApiFunction::factory();
$categoryApiFailed = ($categoryApi instanceof CategoryAdd || $categoryApi instanceof CategoryEdit) && false === $categoryApi->result?->succeeded;

$structureContext = new StructureContext(
    categoryId: Request::request('category_id', 'int'),
    articleId: Request::request('article_id', 'int'),
    languageId: Request::request('language', 'int'),
    contentSectionId: Request::request('content_section_id', 'int'),
    artStart: Request::request('artstart', 'int'),
    catStart: Request::request('catstart', 'int'),
    editId: Request::request('edit_id', 'int'),
    function: match (true) {
        $categoryApiFailed && $categoryApi instanceof CategoryAdd => 'add_cat',
        $categoryApiFailed => 'edit_cat',
        default => Request::request('function', 'string'),
    },
);

$user = Core::requireUser();

if (0 === $structureContext->languageId) {
    if (Language::exists(0)) {
        echo Message::error('Oooops. Your language ids start with <code>0</code>. Looks like a broken REDAXO 4.x to 5.x upgrade. Please update all your database tables, php code (if there are any hard coded language ids) aswell as additional configurations in add-ons, e.g. YRewrite. You may start with updating those tables: <code>rex_article</code>, <code>rex_article_slice</code>, <code>rex_language</code>, by increasing every language id <code>+ 1</code>.');
        exit;
    }
    echo Message::error('You have no permission to access this area');
    exit;
}

// --------------------------------------------- TITLE
echo View::title(I18n::msg('title_structure'));

// --------------------------------------------- Languages
echo View::languageSwitch($structureContext->getContext());

// --------------------------------------------- Path
$categoryId = $structureContext->categoryId;
$languageId = $structureContext->languageId;
echo View::structureBreadcrumb($categoryId, $structureContext->articleId, $languageId);

// -------------- STATUS_TYPE Map
$statusTypes = ArticleHandler::statusTypes();

// --------------------------------------------- API MESSAGES
echo ApiFunction::getMessage();

// --------------------------------------------- KATEGORIE LISTE
$catName = I18n::msg('root_level');
$category = Category::get($structureContext->categoryId, $structureContext->languageId);
if ($category) {
    $catName = $category->name;
}

// --------------------- COUNT CATEGORY ROWS

$KAT = Sql::factory();
// $KAT->setDebug();
if (count($structureContext->getMountpoints()) > 0 && 0 === $structureContext->categoryId) {
    $parentIds = $KAT->in($structureContext->getMountpoints());
    $KAT->setQuery('SELECT COUNT(*) as rowCount FROM rex_category WHERE id IN (' . $parentIds . ')');
} else {
    $KAT->setQuery('SELECT COUNT(*) as rowCount FROM rex_category c JOIN rex_article a ON a.id = c.id WHERE a.parent_id <=> ?', [$structureContext->categoryId ?: null]);
}

// --------------------- ADD PAGINATION

$catPager = new Pager(cursorName: 'catstart');
$catPager->setRowCount($KAT->getIntValue('rowCount'));
echo new Pagination($catPager, $structureContext->getContext())->render();

// --------------------- GET THE DATA

// the categories with their start articles, both in the current language
$categoryListQuery = '
    SELECT a.*, t.*, c.priority AS catpriority, ct.name AS catname
    FROM rex_category c
    JOIN rex_article a ON a.id = c.id
    JOIN rex_article_translation t ON t.article_id = a.id AND t.language_id = ?
    JOIN rex_category_translation ct ON ct.category_id = c.id AND ct.language_id = t.language_id
';

if (count($structureContext->getMountpoints()) > 0 && 0 === $structureContext->categoryId) {
    $parentIds = $KAT->in($structureContext->getMountpoints());

    $KAT->setQuery('SELECT parent_id FROM rex_article WHERE id IN (' . $parentIds . ') GROUP BY parent_id');
    $orderBy = $KAT->getRows() > 1 ? 'ct.name' : 'c.priority';

    $KAT->setQuery($categoryListQuery . ' WHERE a.id IN (' . $parentIds . ') ORDER BY ' . $orderBy . ' LIMIT ' . $catPager->getCursor() . ',' . $catPager->getRowsPerPage(), [$structureContext->languageId]);
} else {
    $KAT->setQuery($categoryListQuery . ' WHERE a.parent_id <=> ? ORDER BY c.priority LIMIT ' . $catPager->getCursor() . ',' . $catPager->getRowsPerPage(), [$structureContext->languageId, $structureContext->categoryId ?: null]);
}

$echo = '';
// ---------- INLINE THE EDIT/ADD FORM
if ('add_cat' === $structureContext->function || 'edit_cat' === $structureContext->function) {
    $echo .= '
    <form action="' . $structureContext->getContext()->getUrl(['catstart' => $structureContext->catStart]) . '" method="post">
        <fieldset>

            <input type="hidden" name="edit_id" value="' . $structureContext->editId . '" />';
}

// the status of a category or an article, switchable with a url built by `$url` (the target status, `null` for the next one)
$statusToggle = /** @param (Closure(int|null): string)|null $url */ static function (int $status, ?Closure $url) use ($statusTypes): StatusToggle {
    $label = $statusTypes[$status][0];
    $on = 1 === $status;
    if (null === $url) {
        return new StatusToggle($label, $on);
    }
    if (count($statusTypes) > 2) {
        $choices = [];
        foreach ($statusTypes as $key => $type) {
            $choices[] = ['label' => $type[0], 'url' => $url($key), 'active' => $key === $status];
        }
        return new StatusToggle($label, $on, choices: $choices);
    }
    return new StatusToggle($label, $on, $url(null));
};

// "change" as the main action, "delete" in the menu; disabled without url, left out without permission
$rowActions = static function (bool $canEdit, ?string $editUrl, bool $canDelete, ?string $deleteUrl): ?Actions {
    $actions = $canEdit ? [new Action(new Translatable('change'), $editUrl, IconName::Edit, disabled: null === $editUrl)] : [];
    $menu = $canDelete ? [new Action(new Translatable('delete'), $deleteUrl, IconName::Delete, danger: true, confirm: I18n::rawMsg('structure_delete_all_languages'), disabled: null === $deleteUrl)] : [];

    return [] === $actions && [] === $menu ? null : new Actions($actions, $menu);
};

// save and cancel of a form row
$formActions = static fn (string $hiddenFields, string $label, string $name, string $cancelUrl): Html => Html::raw($hiddenFields . '<div class="rex-button-toolbar">'
    . (string) new Button($label, variant: ButtonVariant::Primary, size: ButtonSize::Small, accesskey: 'save', type: 'submit', attributes: new HtmlAttributes(['name' => $name]))->render()
    . (string) new Button(new Translatable('form_abort'), $cancelUrl, variant: ButtonVariant::Quiet, size: ButtonSize::Small)->render()
    . '</div>');

$categoryMetaToggle = static fn (MetaForm $meta): string => $meta->hasFields()
    ? (string) new Action(new Translatable('metadata'), icon: IconName::StructureCategoryMetainfo, attributes: new HtmlAttributes([
        'class' => ['collapsed' => !$meta->hasErrors()],
        'data-toggle' => 'collapse',
        'data-target' => '#rex-structure-category-metainfo',
        'aria-controls' => 'rex-structure-category-metainfo',
        'aria-expanded' => $meta->hasErrors() ? 'true' : 'false',
    ]))->render()
    : '';
$categoryMetaRow = static fn (MetaForm $meta): ?TableRow => $meta->hasFields()
    ? new TableRow([
        new TableCell(null),
        new TableCell(Html::raw('<div class="rex-collapse-content">' . $meta->render() . '</div>'), 4),
    ], new HtmlAttributes(['id' => 'rex-structure-category-metainfo', 'class' => ['collapse', 'in' => $meta->hasErrors(), 'rex-u-mark']]))
    : null;

$canEdit = $user->hasPerm('editCategory[]');
$canDelete = $user->hasPerm('deleteCategory[]');
$categoryCancelUrl = $structureContext->getContext()->getUrl(['catstart' => $structureContext->catStart]);
$categoryColumns = [
    TableColumn::forKey(new Translatable('header_id'), 'id', TableColumnType::Id, hiddenLabel: true),
    TableColumn::forKey(new Translatable('header_category'), 'name', attributes: new HtmlAttributes(['class' => ['rex-table-category']])),
    TableColumn::forKey(new Translatable('header_priority'), 'priority', TableColumnType::Priority),
    TableColumn::forKey(new Translatable('status'), 'status'),
    TableColumn::forKey(new Translatable('actions'), 'functions', TableColumnType::Action),
];

/** @var list<array<string, mixed>|TableRow|Html|null> $rows */
$rows = [];

// --------------------- KATEGORIE LIST
for ($i = 0; $i < $KAT->getRows(); ++$i, $KAT->next()) {
    $iCategoryId = $KAT->getIntValue('id');

    $katLink = $structureContext->getContext()->getUrl(['category_id' => $iCategoryId]);

    /** @var Category $katObject */
    $katObject = Category::get($iCategoryId);
    $katHasChildElements = (count($katObject->getChildren()) > 0 || count($katObject->getArticles()) > 1); // contains child categories or articles other than the start article
    $katIcon = new Icon(
        $katHasChildElements ? IconName::Category : IconName::CategoryWithoutElements,
        $katHasChildElements ? I18n::rawMsg('category_has_child_elements') : I18n::rawMsg('category_without_child_elements'),
    );

    $status = $KAT->getIntValue('status');

    $row = [
        'attributes' => new HtmlAttributes(['data-status' => $status]),
        'id' => $iCategoryId,
        'name' => Html::raw('<a class="rex-u-link-expanded" href="' . $katLink . '">' . (string) $katIcon->render() . ' ' . escape($KAT->getStringValue('catname')) . '</a>'),
        'priority' => $KAT->getIntValue('catpriority'),
    ];

    if ($structureContext->hasCategoryPermission()) {
        if ($canEdit && $structureContext->editId === $iCategoryId && 'edit_cat' === $structureContext->function) {
            // --------------------- KATEGORIE EDIT FORM

            $editCategory = Category::require($iCategoryId, $structureContext->languageId);
            $meta = new MetaForm(new MetaContext(MetaEntity::Category, $editCategory, $editCategory));
            if ($categoryApiFailed) {
                $meta->submit();
            }

            $rows[] = [
                'attributes' => new HtmlAttributes(['class' => ['rex-u-mark'], 'data-status' => $status]),
                'name' => Html::raw('<input class="rex-input" type="text" aria-label="' . I18n::msg('header_category') . '" name="category-name" value="' . escape($categoryApiFailed ? Request::post('category-name', 'string') : $KAT->getStringValue('catname')) . '" required maxlength="255" autofocus />'),
                'priority' => Html::raw('<input class="rex-input" type="number" aria-label="' . I18n::msg('header_priority') . '" name="category-position" value="' . ($categoryApiFailed ? Request::post('category-position', 'int') : $KAT->getIntValue('catpriority')) . '" required min="1" inputmode="numeric" />'),
                // ----- EXTENSION POINT
                'status' => Html::raw($categoryMetaToggle($meta) . Extension::dispatch(new CategoryFormButtons($editCategory, $category, $structureContext->languageId))),
                'functions' => $formActions(
                    CategoryEdit::getHiddenFields() . '<input type="hidden" name="category-id" value="' . $structureContext->editId . '" />',
                    I18n::rawMsg('save_category'),
                    'category-edit-button',
                    $categoryCancelUrl,
                ),
            ] + $row;
            $rows[] = $categoryMetaRow($meta);

            // ----- EXTENSION POINT
            $rows[] = Html::raw(Extension::dispatch(new CategoryFormEdit($editCategory, count($categoryColumns))));
        } else {
            // --------------------- KATEGORIE WITH WRITE

            $rows[] = $row + [
                'status' => $statusToggle($status, $user->hasPerm('publishCategory[]')
                    ? static fn (?int $target): string => $structureContext->getContext()->getUrl(['category-id' => $iCategoryId, 'catstart' => $structureContext->catStart] + (null === $target ? [] : ['cat_status' => $target]) + CategoryStatusChange::getUrlParams())
                    : null),
                'functions' => $rowActions(
                    $canEdit,
                    $structureContext->getContext()->getUrl(['edit_id' => $iCategoryId, 'function' => 'edit_cat', 'catstart' => $structureContext->catStart]),
                    $canDelete,
                    $structureContext->getContext()->getUrl(['category-id' => $iCategoryId, 'catstart' => $structureContext->catStart] + CategoryDelete::getUrlParams()),
                ),
            ];
        }
    } elseif ($user->getComplexPerm('structure')->hasCategoryPerm($iCategoryId)) {
        // --------------------- KATEGORIE WITH READ

        $rows[] = $row + [
            'status' => $statusToggle($status, null),
            'functions' => $rowActions($canEdit, null, $canDelete, null),
        ];
    }
}

// --------------------- KATEGORIE ADD FORM

if ('add_cat' === $structureContext->function && $user->hasPerm('addCategory[]') && $structureContext->hasCategoryPermission()) {
    $meta = new MetaForm(new MetaContext(MetaEntity::Category, category: Category::get($structureContext->categoryId, $structureContext->languageId)));
    if ($categoryApiFailed) {
        $meta->submit();
    }

    $rows[] = [
        'attributes' => new HtmlAttributes(['class' => 'rex-u-mark']),
        'id' => '-',
        'name' => Html::raw('<input class="rex-input" type="text" aria-label="' . I18n::msg('header_category') . '" name="category-name" value="' . escape(Request::post('category-name', 'string')) . '" required maxlength="255" autofocus />'),
        'priority' => Html::raw('<input class="rex-input" type="number" aria-label="' . I18n::msg('header_priority') . '" name="category-position" value="' . ($categoryApiFailed ? Request::post('category-position', 'int') : $catPager->getRowCount() + 1) . '" required min="1" inputmode="numeric" />'),
        'status' => Html::raw($categoryMetaToggle($meta) . Extension::dispatch(new CategoryFormButtons(null, $category, $structureContext->languageId))),
        'functions' => $formActions(
            CategoryAdd::getHiddenFields() . '<input type="hidden" name="parent-category-id" value="' . $structureContext->categoryId . '" />',
            I18n::rawMsg('add_category'),
            'category-add-button',
            $categoryCancelUrl,
        ),
    ];
    $rows[] = $categoryMetaRow($meta);

    // ----- EXTENSION POINT
    $rows[] = Html::raw(Extension::dispatch(new CategoryFormAdd($category, $structureContext->languageId, count($categoryColumns))));
}

// opens the add form, which takes the place of the button at the end of the list
$addCategory = $user->hasPerm('addCategory[]') && $structureContext->hasCategoryPermission()
    ? new Button(new Translatable('add_category'), $structureContext->getContext()->getUrl(['function' => 'add_cat', 'catstart' => $catPager->getCursor($catPager->getLastPage())]), IconName::AddCategory, ButtonVariant::Insert, accesskey: 'add')
    : null;

$echo .= (string) new Table(
    $categoryColumns,
    array_filter($rows),
    rowAttributes: static fn (array $row): HtmlAttributes => Type::instanceOf($row['attributes'], HtmlAttributes::class),
    add: $addCategory,
    adding: 'add_cat' === $structureContext->function,
    attributes: new HtmlAttributes(['data-hover' => true]),
)->render();

if ('add_cat' === $structureContext->function || 'edit_cat' === $structureContext->function) {
    $echo .= '
    </fieldset>
</form>';
}

$heading = I18n::msg('structure_categories_caption', $catName);
if (0 === $structureContext->categoryId) {
    $heading = I18n::msg('structure_root_level_categories_caption');
}
$fragment = new Fragment();
$fragment->setVar('heading', $heading, false);
$fragment->setVar('content', $echo, false);
echo $fragment->parse('core/page/section.php');

// --------------------------------------------- ARTIKEL LISTE

$echo = '';

// working versions with unpublished changes of the articles the user may edit, by article id
$changedWorkVersions = [];
if (Core::getConfig('article_work_version', false)) {
    $changedWorkVersions = array_column(ArticleRevision::findChanged($structureContext->languageId, user: $user), null, 'articleId');
}
$workVersionBadge = ' ' . (string) new Badge(I18n::rawMsg('version_workingversion'), BadgeVariant::Warning)->render();

// --------------------- READ TEMPLATES

$templates = Template::getTemplatesForCategory($structureContext->categoryId);
$templateChoices = array_map(static fn (Template $template) => $template->name, $templates);
new Collator(Locale::getDefault())->asort($templateChoices);
/** @var array<string, string> $templateChoices */
$templateChoices = $templateChoices ?: ['' => I18n::msg('option_no_template')];

if ($structureContext->categoryId > 0 || (0 === $structureContext->categoryId && !$user->getComplexPerm('structure')->hasMountpoints())) {
    // --------------------- ARTIKEL LIST
    $articleOrderBy = Extension::dispatch(new ArticleListOrder($category, $structureContext->languageId));

    // ---------- COUNT DATA
    $sql = Sql::factory();
    // $sql->setDebug();
    $sql->setQuery('
        SELECT COUNT(*) as artCount
        FROM rex_article a
        LEFT JOIN rex_category c ON c.id = a.id
        WHERE
            (a.parent_id <=> :category_id AND c.id IS NULL) OR (a.id = :category_id AND c.id IS NOT NULL)
    ', [
        'category_id' => $structureContext->categoryId ?: null,
    ]);

    // --------------------- ADD PAGINATION

    $artPager = new Pager(cursorName: 'artstart');
    $artPager->setRowCount($sql->getIntValue('artCount'));
    echo new Pagination($artPager, $structureContext->getContext())->render();

    // ---------- READ DATA
    $sql->setQuery('
        SELECT a.*, t.*, c.id IS NOT NULL AS startarticle
        FROM rex_article a
        JOIN rex_article_translation t ON t.article_id = a.id AND t.language_id = :language_id
        LEFT JOIN rex_category c ON c.id = a.id
        WHERE
            (a.parent_id <=> :category_id AND c.id IS NULL) OR (a.id = :category_id AND c.id IS NOT NULL)
        ORDER BY
            ' . $articleOrderBy . '
        LIMIT ' . $artPager->getCursor() . ',' . $artPager->getRowsPerPage(),
        [
            'category_id' => $structureContext->categoryId ?: null,
            'language_id' => $structureContext->languageId,
        ],
    );

    // ---------- INLINE THE EDIT/ADD FORM
    if ('add_art' === $structureContext->function || 'edit_art' === $structureContext->function) {
        $echo .= '
        <form action="' . $structureContext->getContext()->getUrl(['artstart' => $structureContext->artStart]) . '" method="post">
            <fieldset>';
    }

    $canEdit = $user->hasPerm('editArticle[]');
    $canDelete = $user->hasPerm('deleteArticle[]');
    $articleCancelUrl = $structureContext->getContext()->getUrl(['artstart' => $structureContext->artStart]);
    $templateCell = static fn (string $template): Html => Html::raw('<div class="rex-u-truncate rex-u-truncate-target" title="' . $template . '" >' . $template . '</div>');
    $articleColumns = [
        TableColumn::forKey(new Translatable('header_id'), 'id', TableColumnType::Id, hiddenLabel: true),
        TableColumn::forKey(new Translatable('header_article_name'), 'name', attributes: new HtmlAttributes(['class' => ['rex-table-article-name']])),
        TableColumn::forKey(new Translatable('header_template'), 'template', attributes: new HtmlAttributes(['class' => ['rex-table-template']])),
        TableColumn::forKey(new Translatable('header_date'), 'date', TableColumnType::Date),
        TableColumn::forKey(new Translatable('header_priority'), 'priority', TableColumnType::Priority),
        TableColumn::forKey(new Translatable('status'), 'status'),
        TableColumn::forKey(new Translatable('actions'), 'functions', TableColumnType::Action),
    ];

    $rows = [];

    // --------------------- ARTIKEL LIST
    for ($i = 0; $i < $sql->getRows(); ++$i, $sql->next()) {
        $articleId = $sql->getIntValue('id');
        $isStartArticle = $sql->getBoolValue('startarticle');
        $articleIcon = match (true) {
            $articleId === Article::getSiteStartArticleId() => new Icon(IconName::Sitestartarticle, I18n::rawMsg('startpage')),
            $isStartArticle => new Icon(IconName::Startarticle, I18n::rawMsg('start_article')),
            default => new Icon(IconName::Article),
        };

        $status = $sql->getIntValue('status');
        $tmplKey = ($sql->getNullableStringValue('template') ?? '');
        $tmpl = escape(null !== ($t = Template::get($tmplKey)) ? $t->name : '');

        $row = [
            'attributes' => new HtmlAttributes(['data-status' => $status, 'data-article-id' => $articleId]),
            'id' => $articleId,
            'template' => $templateCell($tmpl),
            'date' => Formatter::intlDate($sql->getDateTimeValue('createdate')),
            'priority' => $sql->getIntValue('priority'),
        ];

        // --------------------- ARTIKEL EDIT FORM

        if ($canEdit && 'edit_art' === $structureContext->function && $articleId === $structureContext->articleId && $structureContext->hasCategoryPermission()) {
            $rows[] = [
                'attributes' => new HtmlAttributes(['class' => ['rex-u-mark']]),
                'name' => Html::raw('<input class="rex-input" type="text" aria-label="' . I18n::msg('header_article_name') . '" name="article-name" value="' . escape($sql->getStringValue('name')) . '" required maxlength="255" autofocus />'),
                'template' => new SelectInput('template', $templateChoices, $sql->getNullableStringValue('template'), attributes: new HtmlAttributes(['aria-label' => I18n::rawMsg('header_template')])),
                'priority' => Html::raw('<input class="rex-input" type="number" aria-label="' . I18n::msg('header_priority') . '" name="article-position" value="' . $sql->getIntValue('priority') . '" required min="1" inputmode="numeric" />'),
                'status' => null,
                'functions' => $formActions(ArticleEdit::getHiddenFields(), I18n::rawMsg('article_save'), 'artedit_function', $articleCancelUrl),
            ] + $row;
        } elseif ($structureContext->hasCategoryPermission()) {
            // --------------------- ARTIKEL NORMAL VIEW | EDIT AND ENTER

            $editModeUrl = $structureContext->getContext()->getUrl(['page' => 'content/edit', 'article_id' => $articleId, 'mode' => 'edit']);

            $rows[] = $row + [
                'name' => Html::raw('<a class="rex-u-link-expanded" href="' . $editModeUrl . '">' . (string) $articleIcon->render() . ' ' . escape($sql->getStringValue('name')) . '</a>' . (isset($changedWorkVersions[$articleId]) ? $workVersionBadge : '')),
                // the status and the deletion of the start article are those of its category
                'status' => $statusToggle($status, !$isStartArticle && $user->hasPerm('publishArticle[]')
                    ? static fn (?int $target): string => $structureContext->getContext()->getUrl(['article_id' => $articleId, 'artstart' => $structureContext->artStart] + (null === $target ? [] : ['art_status' => $target]) + ArticleStatusChange::getUrlParams())
                    : null),
                'functions' => $rowActions(
                    $canEdit,
                    $structureContext->getContext()->getUrl(['article_id' => $articleId, 'function' => 'edit_art', 'artstart' => $structureContext->artStart]),
                    $canDelete,
                    $isStartArticle ? null : $structureContext->getContext()->getUrl(['article_id' => $articleId, 'artstart' => $structureContext->artStart] + ArticleDelete::getUrlParams()),
                ),
            ];
        } else {
            // --------------------- ARTIKEL NORMAL VIEW | NO EDIT NO ENTER

            $rows[] = $row + [
                'name' => Html::raw((string) $articleIcon->render() . ' ' . escape($sql->getStringValue('name'))),
                'status' => $statusToggle($status, null),
                'functions' => $rowActions($canEdit, null, $canDelete, null),
            ];
        }
    }

    // --------------------- ARTIKEL ADD FORM
    if ('add_art' === $structureContext->function && $user->hasPerm('addArticle[]') && $structureContext->hasCategoryPermission()) {
        // new articles inherit the template of the start article
        $template = Article::get($structureContext->categoryId, $structureContext->languageId)?->templateKey;
        $template = isset($templates[$template ?? '']) ? $template : Template::getDefaultKey();

        $rows[] = [
            'attributes' => new HtmlAttributes(['class' => 'rex-u-mark']),
            'id' => '-',
            'name' => Html::raw('<input class="rex-input" type="text" aria-label="' . I18n::msg('header_article_name') . '" name="article-name" required maxlength="255" autofocus />'),
            'template' => new SelectInput('template', $templateChoices, $template, attributes: new HtmlAttributes(['aria-label' => I18n::rawMsg('header_template')])),
            'date' => Formatter::intlDate(time()),
            'priority' => Html::raw('<input class="rex-input" type="number" aria-label="' . I18n::msg('header_priority') . '" name="article-position" value="' . ($artPager->getRowCount() + 1) . '" required min="1" inputmode="numeric" />'),
            'status' => null,
            'functions' => $formActions(ArticleAdd::getHiddenFields(), I18n::rawMsg('article_add'), 'artadd_function', $articleCancelUrl),
        ];
    }

    $addArticle = $user->hasPerm('addArticle[]') && $structureContext->hasCategoryPermission()
        ? new Button(new Translatable('article_add'), $structureContext->getContext()->getUrl(['function' => 'add_art', 'artstart' => $artPager->getCursor($artPager->getLastPage())]), IconName::AddArticle, ButtonVariant::Insert, accesskey: 'add_2')
        : null;

    $echo .= (string) new Table(
        $articleColumns,
        $rows,
        rowAttributes: static fn (array $row): HtmlAttributes => Type::instanceOf($row['attributes'], HtmlAttributes::class),
        add: $addArticle,
        adding: 'add_art' === $structureContext->function,
        attributes: new HtmlAttributes(['data-hover' => true]),
    )->render();

    if ('add_art' === $structureContext->function || 'edit_art' === $structureContext->function) {
        $echo .= '
        </fieldset>
    </form>';
    }
}

$heading = I18n::msg('structure_articles_caption', $catName);
if (0 === $structureContext->categoryId) {
    $heading = I18n::msg('structure_root_level_articles_caption');
}
$fragment = new Fragment();
$fragment->setVar('heading', $heading, false);
$fragment->setVar('content', $echo, false);
echo $fragment->parse('core/page/section.php');

// --------------------------------------------- UNPUBLISHED CHANGES

// the working versions with unpublished changes on this level and below it, in the look of the article list
$rows = [];
foreach ($changedWorkVersions as $version) {
    $article = Article::require($version['articleId'], $version['languageId']);
    if (0 !== $structureContext->categoryId && $article->categoryId !== $structureContext->categoryId && !in_array($structureContext->categoryId, $article->path, true)) {
        continue;
    }

    $articleIcon = match (true) {
        $article->id === Article::getSiteStartArticleId() => new Icon(IconName::Sitestartarticle, I18n::rawMsg('startpage')),
        $article->isStartArticle() => new Icon(IconName::Startarticle, I18n::rawMsg('start_article')),
        default => new Icon(IconName::Article),
    };
    $url = $structureContext->getContext()->getUrl(['page' => 'content/edit', 'article_id' => $article->id, 'category_id' => $article->categoryId ?? 0, 'mode' => 'edit']);

    $rows[] = [
        'attributes' => new HtmlAttributes(['data-status' => (int) $article->isOnline(), 'data-article-id' => $article->id]),
        'id' => $article->id,
        'name' => Html::raw('<a class="rex-u-link-expanded" href="' . $url . '">' . (string) $articleIcon->render() . ' ' . escape($article->name) . '</a>'),
        // a working version without slices names nobody and no time
        'editor' => User::forLogin($version['user'])?->name ?: $version['user'],
        'date' => '' === $version['date'] ? '' : Formatter::intlDateTime($version['date']),
    ];
}

if ($rows) {
    // header and table like the sections of the categories and articles above
    echo new Section(
        header: new Translatable('version_changed_caption'),
        content: new Table(
            [
                TableColumn::forKey(new Translatable('header_id'), 'id', TableColumnType::Id, hiddenLabel: true),
                TableColumn::forKey(new Translatable('header_article_name'), 'name', attributes: new HtmlAttributes(['class' => ['rex-table-article-name']])),
                TableColumn::forKey(new Translatable('version_changed_editor'), 'editor', attributes: new HtmlAttributes(['class' => ['rex-table-template']])),
                TableColumn::forKey(new Translatable('version_changed_date'), 'date', TableColumnType::Date),
            ],
            $rows,
            rowAttributes: static fn (array $row): HtmlAttributes => Type::instanceOf($row['attributes'], HtmlAttributes::class),
            attributes: new HtmlAttributes(['data-hover' => true]),
        ),
    )->render();
}
