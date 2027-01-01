<?php

namespace Redaxo\Core\Tests\Content;

use Override;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Database\Sql;

/** @internal */
final class ArticleSliceTest extends TestCase
{
    private int $articleId;

    #[Override]
    protected function setUp(): void
    {
        // the slices need an article to hang off, see the foreign key of `rex_article_slice`
        $this->articleId = Sql::factory()
            ->setTable('rex_article')
            ->setValues(['parent_id' => null, 'priority' => 1, 'path' => '|'])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();

        Sql::factory()
            ->setTable('rex_article_translation')
            ->setValues(['article_id' => $this->articleId, 'language_id' => 1, 'name' => 'test', 'status' => 1])
            ->insert();
    }

    #[Override]
    protected function tearDown(): void
    {
        // the translation and the slices are removed by the foreign keys
        Sql::factory()
            ->setTable('rex_article')
            ->setWhere(['id' => $this->articleId])
            ->delete();
    }

    public function testData(): void
    {
        $id = $this->addSlice(1, 1);

        $slice = ArticleSlice::getArticleSliceById($id);

        self::assertNotNull($slice);

        // MySQL does not keep the key order of JSON objects
        $data = $slice->data;
        ksort($data);
        self::assertSame(['list' => [1, 2], 'text' => 'foo'], $data);
    }

    public function testGetFirstSliceForArticle(): void
    {
        $this->addSlice(1, 1, 22);
        $firstOnline = $this->addSlice(2, 1, 21);
        $first = $this->addSlice(1, 0, 21);

        self::assertSame($first, ArticleSlice::getFirstSliceForArticle($this->articleId, 1)?->id);
        self::assertSame($firstOnline, ArticleSlice::getFirstSliceForArticle($this->articleId, 1, ignoreOfflines: true)?->id);
    }

    public function testGetFirstSliceForContentSection(): void
    {
        $this->addSlice(1, 1, 1);
        $this->addSlice(3, 1, 2);
        $firstOnline = $this->addSlice(2, 1, 2);
        $first = $this->addSlice(1, 0, 2);

        self::assertSame($first, ArticleSlice::getFirstSliceForContentSection(2, $this->articleId, 1)?->id);
        self::assertSame($firstOnline, ArticleSlice::getFirstSliceForContentSection(2, $this->articleId, 1, ignoreOfflines: true)?->id);
    }

    public function testGetNextSlice(): void
    {
        $id = $this->addSlice(1, 1);
        $next = $this->addSlice(2, 0);
        $this->addSlice(4, 1);
        $nextOnline = $this->addSlice(3, 1);
        $this->addSlice(5, 1);

        $slice = ArticleSlice::getArticleSliceById($id);

        self::assertNotNull($slice);
        self::assertSame($next, $slice->getNextSlice()?->id);
        self::assertSame($nextOnline, $slice->getNextSlice(true)?->id);
    }

    public function testGetPreviousSlice(): void
    {
        $this->addSlice(1, 1);
        $previousOnline = $this->addSlice(3, 1);
        $this->addSlice(2, 1);
        $previous = $this->addSlice(4, 0);
        $id = $this->addSlice(5, 1);

        $slice = ArticleSlice::getArticleSliceById($id);

        self::assertNotNull($slice);
        self::assertSame($previous, $slice->getPreviousSlice()?->id);
        self::assertSame($previousOnline, $slice->getPreviousSlice(true)?->id);
    }

    private function addSlice(int $priority, int $status, int $contentSectionId = 1): int
    {
        $sql = Sql::factory();
        $sql
            ->setTable('rex_article_slice')
            ->setValues([
                'article_id' => $this->articleId,
                'language_id' => 1,
                'content_section_id' => $contentSectionId,
                'module' => 'test',
                'revision' => 0,
                'priority' => $priority,
                'status' => $status,
                'data' => '{"text": "foo", "list": [1, 2]}',
            ])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert();

        return $sql->getLastId();
    }
}
