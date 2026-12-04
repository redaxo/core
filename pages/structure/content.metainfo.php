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
use Redaxo\Core\Http\Context;
use Redaxo\Core\Http\Request;
use Redaxo\Core\MetaInfo\MetaContext;
use Redaxo\Core\MetaInfo\MetaEntity;
use Redaxo\Core\MetaInfo\MetaForm;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Redaxo\Core\Util\Formatter;
use Redaxo\Core\View\Component\Button;
use Redaxo\Core\View\Component\ButtonVariant;
use Redaxo\Core\View\Component\StatusToggle;
use Redaxo\Core\View\Fragment;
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
$panels[] = '<dt>' . I18n::msg('created_by') . '</dt><dd>' . escape($article->getValue('createuser')) . '</dd>';
$panels[] = '<dt>' . I18n::msg('created_on') . '</dt><dd>' . Formatter::intlDate($article->getValue('createdate')) . '</dd>';
$panels[] = '<dt>' . I18n::msg('updated_by') . '</dt><dd>' . escape($article->getValue('updateuser')) . '</dd>';
$panels[] = '<dt>' . I18n::msg('updated_on') . '</dt><dd>' . Formatter::intlDate($article->getValue('updatedate')) . '</dd>';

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

$content[] = '<dl class="rex-u-dl-horizontal rex-u-align-start">' . implode('', $panels) . '</dl>';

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

    $csrfToken = CsrfToken::factory('metainfo');

    $message = '';
    if (Request::post('savemeta', 'boolean')) {
        $articleName = Request::post('meta_article_name', 'string');

        if (!$csrfToken->isValid()) {
            $message = Message::error(I18n::msg('csrf_token_invalid'));
        } elseif (!$meta->submit()) {
            $message = Message::error(I18n::msg('minfo_metadata_invalid'));
        } else {
            try {
                ArticleHandler::edit($articleId, $languageId, ['name' => $articleName], $meta->values());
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
        vertical: true,
    )->render();
    $form .= $meta->render(vertical: true);

    $content[] = '
              <div id="rex-page-sidebar-metainfo">
                <form action="' . $context->getUrl() . '" method="post" enctype="multipart/form-data">
                    ' . $message . '
                    <fieldset>
                        <input type="hidden" name="save" value="1" />
                        <input type="hidden" name="content_section_id" value="' . $ctype . '" />
                        ' . $csrfToken->getHiddenField() . '
                        ' . $form . '
                        ' . (string) new Button(new Translatable('update_metadata'), variant: ButtonVariant::Primary, accesskey: 'save', type: 'submit', attributes: new HtmlAttributes([
        'class' => ['rex-u-float-start'],
        'name' => 'savemeta',
        'value' => '1',
    ]))->render() . '
                    </fieldset>
                </form>
              </div>
                ';
}

// ------------------

$fragment = new Fragment();
$fragment->setVar('title', '<i class="rex-icon rex-icon-info" aria-hidden="true"></i> ' . I18n::msg('metadata'), false);
$fragment->setVar('body', implode('', $content), false);
$fragment->setVar('article_id', $articleId, false);
$fragment->setVar('language', $languageId, false);
$fragment->setVar('ctype', $ctype, false);
$fragment->setVar('collapse', true);
$fragment->setVar('collapsed', false);
return $fragment->parse('core/page/section.php');
