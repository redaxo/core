<?php

use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\ExtensionPoint\LanguageFormAdd;
use Redaxo\Core\Language\ExtensionPoint\LanguageFormButtons;
use Redaxo\Core\Language\ExtensionPoint\LanguageFormEdit;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Language\LanguageHandler;
use Redaxo\Core\MetaInfo\MetaContext;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\View\Component\Action;
use Redaxo\Core\View\Component\Actions;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonSize;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\IconName;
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

use function Redaxo\Core\View\escape;

/** Verwaltung der Content Sprachen. */

$content = '';
$message = '';

// -------------- Defaults
$languageId = Request::request('language_id', 'int');
$languageCode = Request::request('language_code', 'string');
$languageName = Request::request('language_name', 'string');
$languagePrio = Request::request('language_prio', 'int');
$languageStatus = Request::request('language_status', 'bool');
$func = Request::request('func', 'string');

// -------------- Form Submits
$addClangSave = Request::post('add_language_save', 'boolean');
$editClangSave = Request::post('edit_language_save', 'boolean');

$error = '';
$success = '';

$csrfToken = CsrfToken::factory('language');

// ----- delete language
if ('delete' == $func && '' != $languageId && Language::exists($languageId)) {
    try {
        if (!$csrfToken->isValid()) {
            throw new UserMessageException(I18n::msg('csrf_token_invalid'));
        }
        LanguageHandler::delete($languageId);
        $success = I18n::msg('language_deleted');
        $func = '';
        $languageId = 0;
    } catch (UserMessageException $e) {
        echo Message::error($e->getMessage());
    }
}

if ('editstatus' === $func && Language::exists($languageId)) {
    try {
        if (!$csrfToken->isValid()) {
            throw new UserMessageException(I18n::msg('csrf_token_invalid'));
        }
        LanguageHandler::edit($languageId, ['status' => $languageStatus]);
        $success = I18n::msg('language_edited');
        $func = '';
        $languageId = 0;
    } catch (UserMessageException $e) {
        echo Message::error($e->getMessage());
    }
}

$meta = null;

// ----- add language
if ($addClangSave || $editClangSave) {
    $meta = new MetaForm(new MetaContext(MetaEntity::Language, $editClangSave ? Language::get($languageId) : null));
    $metaValid = $meta->submit();

    if (!$csrfToken->isValid()) {
        $error = I18n::msg('csrf_token_invalid');
        $func = $addClangSave ? 'add' : 'edit';
    } elseif ('' == $languageCode) {
        $error = I18n::msg('enter_code');
        $func = $addClangSave ? 'add' : 'edit';
    } elseif ('' == $languageName) {
        $error = I18n::msg('enter_name');
        $func = $addClangSave ? 'add' : 'edit';
    } elseif (array_any(Language::getAll(), static fn (Language $language): bool => $language->id !== $languageId && $language->code === $languageCode)) {
        $error = I18n::msg('code_exists');
        $func = $addClangSave ? 'add' : 'edit';
    } elseif (!$metaValid) {
        $error = I18n::msg('minfo_metadata_invalid');
        $func = $addClangSave ? 'add' : 'edit';
    } elseif ($addClangSave) {
        $success = I18n::msg('language_created');
        LanguageHandler::add(['code' => $languageCode, 'name' => $languageName, 'priority' => $languagePrio], $meta->values());
        $languageId = 0;
        $func = '';
    } else {
        if (Language::exists($languageId)) {
            LanguageHandler::edit($languageId, ['code' => $languageCode, 'name' => $languageName, 'priority' => $languagePrio], $meta->values());
            $success = I18n::msg('language_edited');
            $func = '';
            $languageId = 0;
        }
    }
}

if ('' != $success) {
    $message .= Message::success($success);
}

if ('' != $error) {
    $message .= Message::error($error);
}

$metaToggle = static fn (MetaForm $meta): string => $meta->hasFields()
    ? (string) new Action(new Translatable('metadata'), icon: IconName::StructureCategoryMetainfo, attributes: new HtmlAttributes([
        'class' => ['collapsed' => !$meta->hasErrors()],
        'data-toggle' => 'collapse',
        'data-target' => '#rex-language-metainfo',
        'aria-controls' => 'rex-language-metainfo',
        'aria-expanded' => $meta->hasErrors() ? 'true' : 'false',
    ]))->render()
    : '';
$metaRow = static fn (MetaForm $meta): ?TableRow => $meta->hasFields()
    ? new TableRow([
        new TableCell(null),
        new TableCell(Html::raw('<div class="rex-collapse-content">' . $meta->render() . '</div>'), 5),
    ], new HtmlAttributes(['id' => 'rex-language-metainfo', 'class' => ['collapse', 'in' => $meta->hasErrors(), 'rex-u-mark']]))
    : null;

// cells of the language being added or edited
$formCells = static fn (string $form, string $code, string $name, int $priority, string $buttons): array => [
    'mark' => true,
    'code' => Html::raw('<input class="rex-input" type="text" id="rex-form-language-code" name="language_code" value="' . escape($code) . '" required maxlength="35" autocapitalize="off" autocorrect="off" autofocus />'),
    'name' => Html::raw('<input class="rex-input" type="text" id="rex-form-language-name" name="language_name" value="' . escape($name) . '" required maxlength="255" />'),
    'priority' => Html::raw('<input class="rex-input" type="number" id="rex-form-language-prio" name="language_prio" value="' . $priority . '" required min="1" inputmode="numeric" />'),
    'status' => Html::raw($buttons),
    'functions' => Html::raw('<div class="rex-button-toolbar">'
        . (string) new Button(
            new Translatable('add' === $form ? 'language_add' : 'language_update'),
            variant: ButtonVariant::Primary,
            size: ButtonSize::Small,
            accesskey: 'save',
            type: 'submit',
            attributes: new HtmlAttributes(['name' => 'add' === $form ? 'add_language_save' : 'edit_language_save', 'value' => '1']),
        )->render()
        . (string) new Button(new Translatable('form_abort'), Url::currentBackendPage(), variant: ButtonVariant::Quiet, size: ButtonSize::Small)->render()
        . '</div>'),
];

$rows = [];

$sql = Sql::factory()->setQuery('SELECT * FROM rex_language ORDER BY priority');
foreach ($sql as $row) {
    $langId = $sql->getIntValue('id');

    if ('edit' == $func && $languageId == $langId) {
        $language = Language::require($langId);
        $meta ??= new MetaForm(new MetaContext(MetaEntity::Language, $language));

        // ----- EXTENSION POINT
        $rows[] = ['id' => $langId] + $formCells('edit', $sql->getStringValue('code'), $sql->getStringValue('name'), $sql->getIntValue('priority'), $metaToggle($meta) . Extension::dispatch(new LanguageFormButtons($language)));
        $rows[] = $metaRow($meta);
        // ----- EXTENSION POINT
        $rows[] = Html::raw(Extension::dispatch(new LanguageFormEdit($language)));
        continue;
    }

    $editLink = Url::currentBackendPage(['func' => 'edit', 'language_id' => $langId]) . '#rex-form-system-language';
    $status = $sql->getBoolValue('status') ? 'online' : 'offline';

    $isStart = $langId == Language::getStartId();
    $rows[] = [
        'mark' => false,
        'id' => $langId,
        'code' => $sql->getStringValue('code'),
        'name' => Html::raw('<a href="' . $editLink . '">' . escape($sql->getStringValue('name')) . '</a>'),
        'priority' => $sql->getIntValue('priority'),
        'status' => new StatusToggle(
            new Translatable('language_' . $status),
            $sql->getBoolValue('status'),
            Url::currentBackendPage(['language_id' => $langId, 'func' => 'editstatus', 'language_status' => $sql->getBoolValue('status') ? 0 : 1] + $csrfToken->getUrlParams()),
        ),
        'functions' => new Actions(
            [new Action(new Translatable('edit'), $editLink, IconName::Edit)],
            [new Action(
                new Translatable('delete'),
                $isStart ? null : Url::currentBackendPage(['func' => 'delete', 'language_id' => $langId] + $csrfToken->getUrlParams()),
                IconName::Delete,
                danger: true,
                confirm: I18n::rawMsg('delete') . ' ?',
                disabled: $isStart,
            )],
        ),
    ];
}

if ('add' == $func) {
    $meta ??= new MetaForm(new MetaContext(MetaEntity::Language));

    // ----- EXTENSION POINT
    $rows[] = ['id' => '–'] + $formCells('add', $languageCode, $languageName, $languagePrio ?: Language::count() + 1, $metaToggle($meta) . Extension::dispatch(new LanguageFormButtons()));
    $rows[] = $metaRow($meta);
    // ----- EXTENSION POINT
    $rows[] = Html::raw(Extension::dispatch(new LanguageFormAdd()));
}

$content .= (string) new Table(
    [
        TableColumn::forKey(new Translatable('id'), 'id', TableColumnType::Id),
        TableColumn::forKey(new Translatable('language_code'), 'code'),
        TableColumn::forKey(new Translatable('language_name'), 'name'),
        TableColumn::forKey(new Translatable('language_priority'), 'priority', TableColumnType::Priority),
        TableColumn::forKey(new Translatable('status'), 'status'),
        TableColumn::forKey(new Translatable('actions'), 'functions', TableColumnType::Action),
    ],
    array_filter($rows),
    rowAttributes: static fn (array $row): HtmlAttributes => new HtmlAttributes(['class' => ['rex-u-mark' => (bool) ($row['mark'] ?? false)]]),
    add: new Button(new Translatable('language_add'), Url::currentBackendPage(['func' => 'add']) . '#language', IconName::AddLanguage, ButtonVariant::Insert, accesskey: 'add'),
    adding: 'add' === $func,
    attributes: new HtmlAttributes(['data-hover' => true]),
)->render();

echo $message;

$fragment = new Fragment();
$fragment->setVar('title', I18n::msg('language_caption'), false);
$fragment->setVar('content', $content, false);
$content = $fragment->parse('core/page/section.php');

if ('add' == $func || 'edit' == $func) {
    $content = '
        <form id="rex-form-system-language" action="' . Url::currentBackendPage() . '" method="post">
            <fieldset>
                <input type="hidden" name="language_id" value="' . $languageId . '" />
                ' . $csrfToken->getHiddenField() . '
                ' . $content . '
            </fieldset>
        </form>
        ';
}

echo $content;
