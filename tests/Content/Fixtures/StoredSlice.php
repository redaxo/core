<?php

namespace Redaxo\Core\Tests\Content\Fixtures;

use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Content\ArticleSliceReference;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Util\Type;

use function count;

/** Creates slices as they may exist in the database although they could not be saved, e.g. of a removed module. */
final class StoredSlice
{
    private function __construct() {}

    /** @param array<string, mixed> $data */
    public static function create(int $articleId, string $moduleKey, array $data = []): ArticleSlice
    {
        $sql = Sql::factory();
        $priority = count($sql->getArray('SELECT id FROM rex_article_slice WHERE article_id = ?', [$articleId])) + 1;

        $id = $sql
            ->setTable('rex_article_slice')
            ->setValues([
                'article_id' => $articleId,
                'language_id' => 1,
                'content_section_id' => 1,
                'module' => $moduleKey,
                'revision' => 0,
                'priority' => $priority,
                'data' => ArticleSlice::encodeData($data),
            ])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();

        $slice = Type::notNull(ArticleSlice::getArticleSliceById($id, 1));
        ArticleSliceReference::update($slice);

        return $slice;
    }
}
