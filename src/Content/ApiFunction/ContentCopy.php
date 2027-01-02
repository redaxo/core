<?php

namespace Redaxo\Core\Content\ApiFunction;

use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Exception\ApiFunctionException;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ContentHandler;
use Redaxo\Core\Content\Module;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;

/**
 * @internal
 */
#[AsApiFunction('content_copy')]
final class ContentCopy extends ApiFunction
{
    #[Override]
    public function execute(): Result
    {
        $user = Core::requireUser();
        if (!$user->hasPerm('copyContent[]')) {
            throw new ApiFunctionException('User has no permission to copy content!');
        }

        $articleId = Request::request('article_id', 'int');
        $fromLanguageId = Request::request('language_a', 'int');
        $toLanguageId = Request::request('language_b', 'int');
        $overwrite = Request::request('overwrite', 'bool', false);

        $article = Article::get($articleId, $fromLanguageId);
        if (!$article instanceof Article) {
            throw new ApiFunctionException('Unable to find article with id "' . $articleId . '" and language "' . $fromLanguageId . '"!');
        }

        if (
            !$user->getComplexPerm('language')->hasPerm($fromLanguageId)
            || !$user->getComplexPerm('language')->hasPerm($toLanguageId)
            || !$user->getComplexPerm('structure')->hasCategoryPerm($article->categoryId)
        ) {
            throw new ApiFunctionException(I18n::msg('no_rights_to_this_function'));
        }

        $revision = null;
        if (!ContentHandler::canEditRevision(ArticleRevision::LIVE)) {
            // the copy lands in the working version, both sides start with their live content
            $revision = ArticleRevision::WORK;
            ArticleRevision::prepare($articleId, $fromLanguageId);
            ArticleRevision::prepare($articleId, $toLanguageId);
        }

        $forbiddenModules = $this->getForbiddenModules($user, $articleId, $fromLanguageId, $revision);
        if ($overwrite) {
            $forbiddenModules += $this->getForbiddenModules($user, $articleId, $toLanguageId, $revision);
        }
        if ($forbiddenModules) {
            throw new ApiFunctionException(I18n::msg('content_copy_missing_module_perms', implode(', ', $forbiddenModules)));
        }

        ContentHandler::copyContent($articleId, $articleId, $fromLanguageId, $toLanguageId, $revision, $overwrite);

        return new Result(true, I18n::msg('content_contentcopy'));
    }

    /** @return array<string, string> names of the used modules the user has no permission for, indexed by module key */
    private function getForbiddenModules(User $user, int $articleId, int $languageId, ?int $revision): array
    {
        $query = 'SELECT DISTINCT module FROM rex_article_slice WHERE article_id = ? AND language_id = ?';
        $params = [$articleId, $languageId];
        if (null !== $revision) {
            $query .= ' AND revision = ?';
            $params[] = $revision;
        }

        $modulePerm = $user->getComplexPerm('modules');

        $modules = [];
        foreach (Sql::factory()->setQuery($query, $params) as $row) {
            $moduleKey = $row->getStringValue('module');
            // slices of modules that don't exist anymore have no output and no permission to check
            $module = Module::getClass($moduleKey);
            if ($module && !$modulePerm->hasPerm($moduleKey)) {
                $modules[$moduleKey] = $module::name();
            }
        }
        asort($modules);

        return $modules;
    }
}
