<?php

use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Content\ApiFunction\ArticleStatusChange;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleHandler;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Content\StructureContext;
use Redaxo\Core\Content\Template;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\Form\FieldRow;
use Redaxo\Core\Form\Widget\Input;
use Redaxo\Core\Form\Widget\SelectInput;
use Redaxo\Core\Http\Context;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\MetaInfo\MetaContext;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\StatusToggle;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

assert(isset($articleId) && is_int($articleId));
assert(isset($languageId) && is_int($languageId));
assert(isset($ctype) && is_int($ctype));

$content = [];

$article = Article::get($articleId, $languageId);
$articleStatusTypes = ArticleHandler::statusTypes();
$status = (int) $article->getValue('status');

// ------------------

$panels = [];
// date and user of a change in one line, the sidebar is narrow
$change = static fn (string $date, string $user): string => implode(' · ', array_filter([$date, $user], static fn (string $part) => '' !== $part));
$panels[] = '<dt>' . I18n::msg('created') . '</dt><dd>' . $change(Formatter::intlDate($article->getValue('createdate')), escape((string) $article->getValue('createuser'))) . '</dd>';
$panels[] = '<dt>' . I18n::msg('updated') . '</dt><dd>' . $change(Formatter::intlDate($article->getValue('updatedate')), escape((string) $article->getValue('updateuser'))) . '</dd>';

$structureContext = new StructureContext(
    categoryId: $article->categoryId ?? 0,
    articleId: Request::request('article_id', 'int'),
    languageId: Request::request('language', 'int'),
);

// the status of the start article is that of its category
$statusUrl = static fn (?int $target): string => $structureContext->getContext()->getUrl([
    'article_id' => $articleId,
    'page' => 'content/edit',
    'mode' => 'edit',
] + (null === $target ? [] : ['art_status' => $target]) + ArticleStatusChange::getUrlParams());
$canSwitch = 0 == $article->getValue('startarticle') && Core::requireUser()->hasPerm('publishArticle[]');
$choices = [];
if ($canSwitch && count($articleStatusTypes) > 2) {
    foreach ($articleStatusTypes as $key => $type) {
        $choices[] = ['label' => $type[0], 'url' => $statusUrl($key), 'active' => $key === $status];
    }
}
$articleStatus = new StatusToggle(
    $articleStatusTypes[$status][0],
    1 === $status,
    $canSwitch && [] === $choices ? $statusUrl(null) : null,
    $choices,
);

$panels[] = '<dt>' . I18n::msg('status') . '</dt><dd>' . (string) $articleStatus->render() . '</dd>';

$content[] = '<dl class="rex-u-dl-compact">' . implode('', $panels) . '</dl>';

// ------------------

$article = Sql::factory();
$article->setQuery('
    SELECT article.*, translation.*, category.id IS NOT NULL AS startarticle
    FROM rex_article AS article
    JOIN rex_article_translation AS translation ON translation.article_id = article.id
    LEFT JOIN rex_category AS category ON category.id = article.id
    WHERE
        article.id = ?
        AND translation.language_id = ?
', [$articleId, $languageId]);

if (1 == $article->getRows()) {
    $template = Template::get($article->getNullableStringValue('template') ?? '');

    $ctype = Request::request('content_section_id', 'int', 1);
    if ($ctype < 1 || !$template?->hasContentSection($ctype)) {
        $ctype = 1;
    }

    $context = new Context([
        'page' => Controller::getCurrentPage(),
        'article_id' => $articleId,
        'language' => $languageId,
        'content_section_id' => $ctype,
    ]);

    $editedArticle = Article::require($articleId, $languageId);
    $categoryId = $editedArticle->categoryId ?? 0;
    $meta = new MetaForm(new MetaContext(MetaEntity::Article, $editedArticle, $categoryId > 0 ? Category::get($categoryId, $languageId) : null));
    $articleName = $editedArticle->name;

    // The same permission as in the structure table; other users only see the data.
    $canEdit = Core::requireUser()->hasPerm('editArticle[]');
    $templateKey = $editedArticle->templateKey ?? '';
    $templateChoices = array_map(static fn (Template $template) => $template->name, Template::getTemplatesForCategory($categoryId));
    new Collator(Locale::getDefault())->asort($templateChoices);
    /** @var array<string, string> $templateChoices */
    if (!isset($templateChoices[$templateKey])) {
        // keep a template that is unknown or not allowed in this category selectable, saving must not switch it
        $templateChoices = [$templateKey => '' === $templateKey ? I18n::rawMsg('option_no_template') : (Template::get($templateKey)->name ?? $templateKey)] + $templateChoices;
    }

    $csrfToken = CsrfToken::factory('metainfo');

    $newTemplateKey = $templateKey;

    $message = '';
    if (Request::post('savemeta', 'boolean')) {
        $articleName = Request::post('meta_article_name', 'string');
        $submittedTemplateKey = Request::post('meta_article_template', 'string', $templateKey);
        if (isset($templateChoices[$submittedTemplateKey])) {
            $newTemplateKey = $submittedTemplateKey;
        }
        $templateChanged = $newTemplateKey !== $templateKey;

        if (!$csrfToken->isValid()) {
            $message = Message::error(I18n::msg('csrf_token_invalid'));
        } elseif (!$canEdit) {
            $message = Message::error(I18n::msg('no_rights_to_this_function'));
        } elseif (!$meta->submit()) {
            $message = Message::error(I18n::msg('minfo_metadata_invalid'));
        } else {
            try {
                $data = ['name' => $articleName];
                if ($templateChanged) {
                    $data['template'] = $newTemplateKey;
                }
                ArticleHandler::edit($articleId, $languageId, $data, $meta->values());
                if ($templateChanged) {
                    // the page above was already rendered with the content sections of the previous template
                    Response::sendRedirect($context->getUrl(['info' => I18n::rawMsg('minfo_metadata_saved')]));
                }
                $message = Message::success(I18n::msg('minfo_metadata_saved'));
            } catch (UserMessageException $e) {
                $message = Message::error($e->getMessage());
            }
        }
    }

    // The article name is not a meta field, but it is offered in the same form, with the same markup.
    $form = (string) new FieldRow(
        new Input('meta_article_name', $articleName, 'rex-id-meta-article-name'),
        new Translatable('header_article_name'),
    )->render();
    $form .= $meta->render();
    $form .= (string) new FieldRow(
        new SelectInput('meta_article_template', $templateChoices, $newTemplateKey, 'rex-id-meta-article-template'),
        new Translatable('header_template'),
    )->render();

    $submitButton = $canEdit ? (string) new Button(new Translatable('update_metadata'), variant: ButtonVariant::Primary, accesskey: 'save', type: 'submit', attributes: new HtmlAttributes([
        'class' => ['rex-u-float-start'],
        'name' => 'savemeta',
        'value' => '1',
    ]))->render() : '';

    $content[] = '
              <div id="rex-page-sidebar-metainfo">
                <form action="' . $context->getUrl() . '" method="post" enctype="multipart/form-data">
                    ' . $message . '
                    <fieldset' . ($canEdit ? '' : ' disabled') . '>
                        <input type="hidden" name="save" value="1" />
                        <input type="hidden" name="content_section_id" value="' . $ctype . '" />
                        ' . $csrfToken->getHiddenField() . '
                        ' . $form . '
                        ' . $submitButton . '
                    </fieldset>
                </form>
              </div>
                ';
}

// ------------------

return (string) new Section(
    Html::raw('<i class="rex-icon rex-icon-info" aria-hidden="true"></i> ' . I18n::msg('metadata') . ' (' . I18n::msg('id') . ' ' . $articleId . ')'),
    Html::raw(implode('', $content)),
    collapsible: true,
)->render();
