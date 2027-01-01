<?php

namespace Redaxo\Core\Content\ApiFunction;

use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Exception\ApiFunctionException;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ContentHandler;
use Redaxo\Core\Content\Module;
use Redaxo\Core\Content\SliceMoveDirection;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Translation\I18n;

/**
 * @internal
 */
#[AsApiFunction('article_slice_move')]
final class ArticleSliceMove extends ApiFunction
{
    #[Override]
    public function execute(): Result
    {
        $user = Core::requireUser();
        if (!$user->hasPerm('moveSlice[]')) {
            throw new ApiFunctionException('User has no permission to move slices!');
        }

        $articleId = Request::request('article_id', 'int');
        $languageId = Request::request('language', 'int');
        $sliceId = Request::request('slice_id', 'int');
        $direction = SliceMoveDirection::tryFrom(Request::request('direction', 'string'));
        if (null === $direction) {
            throw new ApiFunctionException('Invalid move direction.');
        }

        $article = Article::get($articleId, $languageId);
        if (!$article instanceof Article) {
            throw new ApiFunctionException('Unable to find article with id "' . $articleId . '" and language "' . $languageId . '"!');
        }

        // article_id must match: the permission check below is based on the requested article, so slices of
        // other articles (possibly in categories the user has no permission for) must not be addressable here
        $CM = Sql::factory();
        $CM->setQuery('select * from rex_article_slice where id=? and article_id=? and language_id=?', [$sliceId, $articleId, $languageId]);
        if (1 != $CM->getRows()) {
            throw new ApiFunctionException(I18n::msg('module_not_found'));
        }

        $moduleKey = $CM->getStringValue('rex_article_slice.module');
        if (!Module::exists($moduleKey)) {
            throw new ApiFunctionException(I18n::msg('module_not_found'));
        }

        if (
            !$user->getComplexPerm('language')->hasPerm($languageId)
            || !$user->getComplexPerm('structure')->hasCategoryPerm($article->categoryId)
            || !$user->getComplexPerm('modules')->hasPerm($moduleKey)
            || !ContentHandler::canEditRevision($CM->getIntValue('rex_article_slice.revision'))
        ) {
            throw new ApiFunctionException(I18n::msg('no_rights_to_this_function'));
        }

        ContentHandler::moveSlice($sliceId, $languageId, $direction);

        return new Result(true, I18n::msg('slice_moved'));
    }
}
