<?php

namespace Redaxo\Core\Tests\Content;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Content\ArticleCache;
use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Content\ContentHandler;
use Redaxo\Core\Content\Exception\InvalidModuleValuesException;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Content\ExtensionPoint\ArticleSlicesCopying;
use Redaxo\Core\Content\ExtensionPoint\SliceAdding;
use Redaxo\Core\Content\ExtensionPoint\SliceDeleting;
use Redaxo\Core\Content\ExtensionPoint\SliceMoving;
use Redaxo\Core\Content\ExtensionPoint\SliceUpdating;
use Redaxo\Core\Content\SliceMoveDirection;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Tests\Content\Fixtures\TestFieldsModule;
use Redaxo\Core\Tests\Content\Fixtures\TestHooksModule;
use ReflectionProperty;

use const PHP_INT_MAX;

/** @internal */
final class ContentHandlerTest extends TestCase
{
    private int $articleId;

    private mixed $extensions;

    /** @var list<ArticleContentUpdated> */
    private array $events = [];

    #[Override]
    protected function setUp(): void
    {
        // the slices need an article to hang off, see the foreign key of `rex_article_slice`
        $this->articleId = self::createArticle();

        $this->extensions = new ReflectionProperty(Extension::class, 'extensions')->getValue();

        Extension::register(ArticleContentUpdated::NAME, function (ArticleContentUpdated $ep): void {
            $this->events[] = $ep;
        });
    }

    #[Override]
    protected function tearDown(): void
    {
        new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $this->extensions);

        // the translation and the slices are removed by the foreign keys
        Sql::factory()
            ->setTable('rex_article')
            ->setWhere(['id' => $this->articleId])
            ->delete();

        ArticleCache::delete($this->articleId);
    }

    public function testSliceActionsDispatchArticleContentUpdatedWithSlice(): void
    {
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo']);
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'bar']);

        $first = $this->events[0]->slice;
        self::assertNotNull($first);
        self::assertSame('foo', $first->data['headline'] ?? null);
        self::assertSame(1, $first->priority);

        ContentHandler::moveSlice($first->id, 1, SliceMoveDirection::Down);
        ContentHandler::changeSliceStatus($first->id, 0);
        ContentHandler::deleteSlice($first->id);

        self::assertSame(
            ['slice_added', 'slice_added', 'slice_moved', 'slice_status', 'slice_deleted'],
            array_map(static fn (ArticleContentUpdated $ep) => $ep->action, $this->events),
        );

        [, $second, $moved, $status, $deleted] = array_map(static fn (ArticleContentUpdated $ep) => $ep->slice, $this->events);

        self::assertSame('bar', $second->data['headline'] ?? null);
        self::assertNotNull($moved);
        self::assertSame(2, $moved->priority);
        self::assertSame(1, $moved->status);
        self::assertSame(0, $status?->status);
        self::assertSame($first->id, $deleted?->id);
        self::assertNull(ArticleSlice::getArticleSliceById($first->id, 1));
    }

    public function testSliceActionsDispatchEventsBeforehand(): void
    {
        $events = [];
        $listener = static function (SliceAdding|SliceMoving|SliceDeleting|ArticleSlicesCopying $ep) use (&$events): void {
            $events[] = $ep;
        };
        Extension::register([SliceAdding::class, SliceMoving::class, SliceDeleting::class, ArticleSlicesCopying::class], $listener);

        $first = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo']);
        ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo']);

        ContentHandler::moveSlice($first->id, 1, SliceMoveDirection::Down);
        ContentHandler::deleteSlice($first->id);

        $targetId = self::createArticle();
        try {
            ContentHandler::copyContent($this->articleId, $targetId);
        } finally {
            Sql::factory()->setTable('rex_article')->setWhere(['id' => $targetId])->delete();
        }

        self::assertSame(
            [SliceAdding::class, SliceAdding::class, SliceMoving::class, SliceDeleting::class, ArticleSlicesCopying::class],
            array_map(static fn (object $ep) => $ep::class, $events),
        );

        $adding = $events[0] ?? null;
        $moving = $events[2] ?? null;
        $deleting = $events[3] ?? null;
        $copying = $events[4] ?? null;

        self::assertInstanceOf(SliceAdding::class, $adding);
        self::assertSame($this->articleId, $adding->article->id);
        self::assertSame('test_fields', $adding->moduleKey);

        // the slice is passed in its state before the move
        self::assertInstanceOf(SliceMoving::class, $moving);
        self::assertSame($first->id, $moving->slice->id);
        self::assertSame(1, $moving->slice->priority);
        self::assertSame(SliceMoveDirection::Down, $moving->direction);

        self::assertInstanceOf(SliceDeleting::class, $deleting);
        self::assertSame($first->id, $deleting->slice->id);

        self::assertInstanceOf(ArticleSlicesCopying::class, $copying);
        self::assertSame($targetId, $copying->article->id);
        self::assertSame($this->articleId, $copying->source->id);
        self::assertNull($copying->revision);
    }

    public function testSlicesAddedAndMovedWithinTheSameSecondKeepTheirOrder(): void
    {
        $a = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo'])->id;
        $b = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo'])->id;
        $c = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo'], priority: 2)->id;
        $d = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo'], priority: 1)->id;
        self::assertSame([$d, $a, $c, $b], $this->sliceIds());

        ContentHandler::moveSlice($b, 1, SliceMoveDirection::Up);
        self::assertSame([$d, $a, $b, $c], $this->sliceIds());

        ContentHandler::moveSlice($d, 1, SliceMoveDirection::Down);
        self::assertSame([$a, $d, $b, $c], $this->sliceIds());
    }

    public function testAddSliceWithInvalidValues(): void
    {
        try {
            ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['item_count' => 'many']);
            self::fail('Expected exception was not thrown.');
        } catch (InvalidModuleValuesException $e) {
            self::assertSame(['headline', 'item_count'], array_keys($e->fieldErrors));
            self::assertNull($e->moduleError);
        }

        self::assertSame([], $this->sliceIds());
        self::assertSame([], $this->events);
    }

    public function testAddSliceThrowsForUnknownModule(): void
    {
        $this->expectException(UserMessageException::class);

        ContentHandler::addSlice($this->articleId, 1, 1, 'unknown');
    }

    public function testEditSlice(): void
    {
        $slice = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo', 'item_count' => 7, 'hl' => true, 'items' => [['title' => 'a']]]);

        $updating = [];
        Extension::register(SliceUpdating::class, static function (SliceUpdating $ep) use (&$updating): void {
            $updating[] = TestFieldsModule::of($ep->slice)->headline;
        });

        $edited = ContentHandler::editSlice($slice->id, ['headline' => 'bar']);

        self::assertSame($slice->id, $edited->id);
        // the other fields keep their values; MySQL sorts the keys of JSON columns, MariaDB does not
        self::assertArraysAreIdenticalIgnoringOrder(['headline' => 'bar'] + $slice->data, $edited->data);
        self::assertSame(7, $edited->data['item_count'] ?? null);
        self::assertSame($edited->data, ArticleSlice::getArticleSliceById($slice->id, 1)?->data);

        // the slice is passed in its state before the update
        self::assertSame(['foo'], $updating);

        $updated = $this->events[1] ?? null;
        self::assertNotNull($updated);
        self::assertSame('slice_updated', $updated->action);
        self::assertSame('bar', $updated->slice->data['headline'] ?? null);
    }

    /**
     * @param list<string> $expectedFieldErrors
     * @param array<string, mixed> $values
     */
    #[DataProvider('provideEditSliceWithInvalidValues')]
    public function testEditSliceWithInvalidValues(array $expectedFieldErrors, ?string $expectedModuleError, array $values): void
    {
        $slice = ContentHandler::addSlice($this->articleId, 1, 1, 'test_fields', ['headline' => 'foo']);

        try {
            ContentHandler::editSlice($slice->id, $values);
            self::fail('Expected exception was not thrown.');
        } catch (InvalidModuleValuesException $e) {
            self::assertSame('test_fields', $e->moduleKey);
            self::assertSame($expectedFieldErrors, array_keys($e->fieldErrors));
            self::assertSame($expectedModuleError, $e->moduleError);
        }

        self::assertSame($slice->data, ArticleSlice::getArticleSliceById($slice->id, 1)?->data);
        self::assertSame('foo', TestFieldsModule::of($slice)->headline);
        self::assertCount(1, $this->events);
    }

    /** @return iterable<string, array{list<string>, ?string, array<string, mixed>}> */
    public static function provideEditSliceWithInvalidValues(): iterable
    {
        yield 'invalid fields' => [['headline', 'item_count'], null, ['headline' => '', 'item_count' => 'many']];
        yield 'unknown field' => [['itemCount'], null, ['itemCount' => 3]];
        yield 'invalid item' => [['items.0.link'], null, ['items' => [['title' => 'a', 'link' => PHP_INT_MAX]]]];
        yield 'rejected by validate()' => [[], 'Rejected', ['headline' => 'reject']];
    }

    public function testModuleHooks(): void
    {
        TestHooksModule::$saved = [];

        $slice = ContentHandler::addSlice($this->articleId, 1, 1, 'test_hooks', ['title' => 'Foo']);
        self::assertArraysAreIdenticalIgnoringOrder(['title' => 'Foo', 'slug' => 'foo'], $slice->data);

        $slice = ContentHandler::editSlice($slice->id, ['title' => 'Bar']);
        self::assertArraysAreIdenticalIgnoringOrder(['title' => 'Bar', 'slug' => 'bar'], $slice->data);

        self::assertSame([[$slice->id, 'foo'], [$slice->id, 'bar']], TestHooksModule::savedSlices());
    }

    public function testEditSliceThrowsForUnknownSlice(): void
    {
        $this->expectException(UserMessageException::class);

        ContentHandler::editSlice(PHP_INT_MAX, []);
    }

    /** @return list<int> */
    private function sliceIds(): array
    {
        return array_map(
            static fn (array $row): int => (int) $row['id'],
            Sql::factory()->getArray('SELECT id FROM rex_article_slice WHERE article_id = ? ORDER BY priority', [$this->articleId]),
        );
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
            ->setValues(['article_id' => $id, 'language_id' => 1, 'name' => 'test', 'status' => 1])
            ->insert();

        return $id;
    }
}
