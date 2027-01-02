<?php

namespace Redaxo\Core\Tests\Content;

use Override;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Content\ArticleCache;
use Redaxo\Core\Content\ArticleHandler;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSliceReference;
use Redaxo\Core\Content\ContentHandler;
use Redaxo\Core\Content\ExtensionPoint\ArticleUsageCheck;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Form\Reference;
use Redaxo\Core\Tests\Content\Fixtures\StoredSlice;
use Redaxo\Core\Util\Type;
use ReflectionProperty;

/** @internal */
final class ArticleSliceReferenceTest extends TestCase
{
    private int $articleId;
    private int $linkedId;

    #[Override]
    protected function setUp(): void
    {
        $this->articleId = self::createArticle();
        $this->linkedId = self::createArticle();
    }

    #[Override]
    protected function tearDown(): void
    {
        // the translations, the slices and their references are removed by the foreign keys
        Sql::factory()->setQuery('DELETE FROM rex_article WHERE id IN (?, ?)', [$this->articleId, $this->linkedId]);

        ArticleCache::delete($this->articleId);
        ArticleCache::delete($this->linkedId);
    }

    public function testReferencesFollowTheSlices(): void
    {
        $slice = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo', 'link' => $this->linkedId]);
        self::assertSame([$this->articleId], $this->findLinkingArticles());

        ContentHandler::copyContent($this->articleId, $this->linkedId);
        self::assertSame([$this->articleId, $this->linkedId], $this->findLinkingArticles());

        ArticleRevision::prepare($this->articleId, 1);
        self::assertSame(2, $this->countReferences($this->articleId));

        ContentHandler::deleteSlice($slice->id);
        self::assertSame(1, $this->countReferences($this->articleId));
    }

    public function testReferencesOfCollectionItems(): void
    {
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo', 'items' => [['title' => 'a'], ['title' => 'b', 'link' => $this->linkedId]]]);

        self::assertSame([$this->articleId], $this->findLinkingArticles());
    }

    public function testFieldsWithoutReferences(): void
    {
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo']);
        StoredSlice::create($this->articleId, 'unknown', ['link' => $this->linkedId]);

        self::assertSame(0, $this->countReferences($this->articleId));
    }

    public function testRebuild(): void
    {
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo', 'link' => $this->linkedId]);
        Sql::factory()->setQuery('DELETE r FROM rex_article_slice_reference r JOIN rex_article_slice s ON s.id = r.slice_id WHERE s.article_id = ?', [$this->articleId]);

        ArticleSliceReference::rebuild();

        self::assertSame([$this->articleId], $this->findLinkingArticles());
    }

    public function testDeletingAReferencedArticleFails(): void
    {
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo', 'link' => $this->linkedId]);

        $this->expectException(UserMessageException::class);
        $this->expectExceptionMessageIsOrContains('test ' . $this->articleId);

        ArticleHandler::delete($this->linkedId);
    }

    public function testDeletingAnArticleReferencingItself(): void
    {
        ContentHandler::addSlice($this->linkedId, 1, 1, 'test_fields', ['headline' => 'foo', 'link' => $this->linkedId]);

        ArticleHandler::delete($this->linkedId);

        self::assertSame([], $this->findLinkingArticles());
    }

    public function testExtensionsCanReportUsages(): void
    {
        $extensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());

        try {
            Extension::register(ArticleUsageCheck::class, static function (ArticleUsageCheck $ep): void {
                $ep->usages->add('Foo', 'used by foo ' . $ep->article->id);
            });

            $this->expectException(UserMessageException::class);
            $this->expectExceptionMessageIsOrContains('used by foo ' . $this->linkedId);

            ArticleHandler::delete($this->linkedId);
        } finally {
            new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $extensions);
        }
    }

    /** @return list<int> */
    private function findLinkingArticles(): array
    {
        return array_column(ArticleSliceReference::findArticles(Reference::article($this->linkedId)), 'articleId');
    }

    private function countReferences(int $articleId): int
    {
        return (int) Sql::factory()
            ->setQuery('SELECT COUNT(*) AS c FROM rex_article_slice_reference r JOIN rex_article_slice s ON s.id = r.slice_id WHERE s.article_id = ?', [$articleId])
            ->getValue('c');
    }

    private static function createArticle(): int
    {
        $id = Sql::factory()
            ->setTable('rex_article')
            ->setValues(['parent_id' => null, 'priority' => 1, 'path' => '|'])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();

        Sql::factory()
            ->setTable('rex_article_translation')
            ->setValues(['article_id' => $id, 'language_id' => 1, 'name' => 'test ' . $id, 'status' => 1])
            ->insert();

        return $id;
    }
}
