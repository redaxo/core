<?php

/**
 * @package redaxo\structure\content
 */
class rex_api_content_copy extends rex_api_function
{
    /**
     * @throws rex_api_exception
     *
     * @return rex_api_result
     */
    public function execute()
    {
        $user = rex::requireUser();
        if (!$user->hasPerm('copyContent[]')) {
            throw new rex_api_exception('User has no permission to copy content!');
        }

        $articleId = rex_request('article_id', 'int');
        $clangA = rex_request('clang_a', 'int');
        $clangB = rex_request('clang_b', 'int');
        $overwrite = rex_request('overwrite', 'bool', false);

        $article = rex_article::get($articleId, $clangA);
        if (!$article instanceof rex_article) {
            throw new rex_api_exception('Unable to find article with id "' . $articleId . '" and clang "' . $clangA . '"!');
        }

        if (
            !$user->getComplexPerm('clang')->hasPerm($clangA)
            || !$user->getComplexPerm('clang')->hasPerm($clangB)
            || !$user->getComplexPerm('structure')->hasCategoryPerm($article->getCategoryId())
        ) {
            throw new rex_api_exception(rex_i18n::msg('no_rights_to_this_function'));
        }

        // without the live perm only the working version may be changed
        $revision = rex_content_service::hasRevisionPerm($user, 0) ? null : rex_article_revision::WORK;

        $forbiddenModules = $this->getForbiddenModules($user, $articleId, $clangA, $revision);
        if ($overwrite) {
            $forbiddenModules += $this->getForbiddenModules($user, $articleId, $clangB, $revision);
        }
        if ($forbiddenModules) {
            throw new rex_api_exception(rex_i18n::msg('content_copy_missing_module_perms', implode(', ', $forbiddenModules)));
        }

        if (rex_content_service::copyContent($articleId, $articleId, $clangA, $clangB, $revision, $overwrite)) {
            return new rex_api_result(true, rex_i18n::msg('content_contentcopy'));
        }

        return new rex_api_result(false, rex_i18n::msg('content_errorcopy'));
    }

    /** @return array<int, string> Names of the used modules the user has no permission for, indexed by module id */
    private function getForbiddenModules(rex_user $user, int $articleId, int $clangId, ?int $revision): array
    {
        $query = '
            SELECT DISTINCT m.id, m.name
            FROM ' . rex::getTable('article_slice') . ' s
            INNER JOIN ' . rex::getTable('module') . ' m ON m.id = s.module_id
            WHERE s.article_id = ? AND s.clang_id = ?';
        $params = [$articleId, $clangId];
        if (null !== $revision) {
            $query .= ' AND s.revision = ?';
            $params[] = $revision;
        }
        $query .= ' ORDER BY m.name';

        $modulePerm = $user->getComplexPerm('modules');

        $modules = [];
        foreach (rex_sql::factory()->setQuery($query, $params) as $row) {
            $moduleId = (int) $row->getValue('id');
            if (!$modulePerm->hasPerm($moduleId)) {
                $modules[$moduleId] = rex_i18n::translate((string) $row->getValue('name'), false);
            }
        }

        return $modules;
    }

    protected function requiresCsrfProtection()
    {
        return true;
    }
}
