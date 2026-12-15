<?php

namespace Redaxo\Core\Tests\Content;

use ArrayObject;
use Override;
use PHPUnit\Framework\TestCase;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSlice;
use Redaxo\Core\Content\ArticleSliceHistory;
use Redaxo\Core\Content\ContentHandler;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Content\ExtensionPoint\ArticleWorkVersionDiscarded;
use Redaxo\Core\Content\ExtensionPoint\ArticleWorkVersionPublished;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Security\User;
use Redaxo\Core\Util\Type;
use ReflectionProperty;

use function array_filter;
use function array_map;
use function array_values;

/** @internal */
final class ArticleRevisionTest extends TestCase
{
    private const int ARTICLE = 2_147_483_645;
    private const int COPY = 2_147_483_643;
    private const string USER = 'article_revision_test';

    /** @var array<string, bool> */
    private array $config = [];

    /** @var array<mixed> */
    private array $extensions = [];

    /** @var list<User> */
    private array $users = [];

    #[Override]
    protected function setUp(): void
    {
        foreach (['article_work_version', 'article_history'] as $key) {
            $this->config[$key] = true === Core::getConfig($key);
        }
        $this->extensions = Type::array(new ReflectionProperty(Extension::class, 'extensions')->getValue());

        Sql::factory()
            ->setTable('rex_article')
            ->setValues(['id' => self::ARTICLE, 'parent_id' => null, 'priority' => 1, 'path' => '|'])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert();

        Sql::factory()
            ->setTable('rex_article_translation')
            ->setValues(['article_id' => self::ARTICLE, 'language_id' => 1, 'name' => 'test', 'status' => 1])
            ->insert();
    }

    #[Override]
    protected function tearDown(): void
    {
        // the translation, the slices and their history are removed by the foreign keys
        Sql::factory()->setQuery('DELETE FROM rex_article WHERE id IN (?, ?)', [self::ARTICLE, self::COPY]);

        foreach ($this->users as $user) {
            User::clearInstance($user->id);
            User::clearInstance('login_' . $user->login);
        }
        $this->users = [];
        // the assignments are removed by the foreign keys
        Sql::factory()->setQuery('DELETE FROM rex_user_role WHERE name LIKE ?', [self::USER . '%']);
        Sql::factory()->setQuery('DELETE FROM rex_user WHERE login LIKE ?', [self::USER . '%']);

        foreach ($this->config as $key => $value) {
            Core::setConfig($key, $value);
        }
        new ReflectionProperty(Extension::class, 'extensions')->setValue(null, $this->extensions);
    }

    public function testPrepareStartsWithTheLiveContent(): void
    {
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b']);

        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        ArticleRevision::prepare(self::ARTICLE, 1);

        self::assertSame(['a', 'b'], $this->headlines(ArticleRevision::WORK));
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        // an existing working version is left alone
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'c']);
        ArticleRevision::prepare(self::ARTICLE, 1);

        self::assertSame(['a', 'b'], $this->headlines(ArticleRevision::WORK));
    }

    public function testPublishKeepsTheIdsOfTheLiveSlices(): void
    {
        $a = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        $b = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b']);
        $c = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'c']);
        ArticleRevision::prepare(self::ARTICLE, 1);

        self::assertFalse(ArticleRevision::publish(self::ARTICLE, 1));

        // change the first slice, delete the second one, add a new one at the top
        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK);
        Sql::factory()->setQuery('UPDATE rex_article_slice SET data = ? WHERE id = ?', ['{"headline": "a2"}', $work[0]->id]);
        ContentHandler::deleteSlice($work[1]->id);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'new'], 1, ArticleRevision::WORK);

        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1));
        self::assertSame(['a', 'b', 'c'], $this->headlines(ArticleRevision::LIVE));
        self::assertSame([self::ARTICLE], array_map(static fn (array $version) => $version['articleId'], ArticleRevision::findChanged(1, self::ARTICLE)));

        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));

        self::assertSame(['new', 'a2', 'c'], $this->headlines(ArticleRevision::LIVE));
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        $live = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::LIVE);
        self::assertSame($a->id, $live[1]->id);
        self::assertSame($c->id, $live[2]->id);
        self::assertNull(ArticleSlice::getArticleSliceById($b->id, 1));

        // the new slice is known from now on as well
        $newId = $live[0]->id;
        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK);
        Sql::factory()->setQuery('UPDATE rex_article_slice SET data = ? WHERE id = ?', ['{"headline": "new2"}', $work[0]->id]);
        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));

        $live = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::LIVE);
        self::assertSame($newId, $live[0]->id);
        self::assertSame(['new2', 'a2', 'c'], $this->headlines(ArticleRevision::LIVE));
    }

    public function testDiscardRestoresTheLiveContent(): void
    {
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ArticleRevision::prepare(self::ARTICLE, 1);

        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b'], null, ArticleRevision::WORK);
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1));

        ArticleRevision::discard(self::ARTICLE, 1);

        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));
        self::assertSame(['a'], $this->headlines(ArticleRevision::WORK));
        self::assertSame($work[0]->id, ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK)[0]->id);
    }

    public function testLiveCounterpartMayBeDeleted(): void
    {
        $a = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        $b = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b']);
        ArticleRevision::prepare(self::ARTICLE, 1);
        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK);

        // e.g. edited directly while the working version was disabled, the working version still points to it
        ContentHandler::deleteSlice($b->id);
        ArticleRevision::refresh(self::ARTICLE, 1);
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1));

        // publishing brings the slice back as a new live slice, which becomes the counterpart
        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));
        $live = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::LIVE);
        self::assertSame(['a', 'b'], $this->headlines(ArticleRevision::LIVE));
        self::assertSame($a->id, $live[0]->id);
        self::assertNotSame($b->id, $live[1]->id);
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        // and is updated in place from now on
        Sql::factory()->setQuery('UPDATE rex_article_slice SET data = ? WHERE id = ?', ['{"headline": "b2"}', $work[1]->id]);
        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));
        self::assertSame($live[1]->id, ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::LIVE)[1]->id);
        self::assertSame(['a', 'b2'], $this->headlines(ArticleRevision::LIVE));
    }

    public function testChangesAreDecidedByTheContentOfTheSlices(): void
    {
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b']);
        ArticleRevision::prepare(self::ARTICLE, 1);
        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK);
        $first = Type::instanceOf($work[0] ?? null, ArticleSlice::class);
        $second = Type::instanceOf($work[1] ?? null, ArticleSlice::class);

        $set = static function (ArticleSlice $slice, string $column, int|string $value): void {
            Sql::factory()->setQuery('UPDATE rex_article_slice SET ' . $column . ' = ? WHERE id = ?', [$value, $slice->id]);
        };

        // saved without a change: who saved when does not count
        $set($first, 'updatedate', '2030-01-01 00:00:00');
        $set($first, 'updateuser', 'someone');
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        // set back exactly as stored, the comparison is on the stored value
        $data = (string) Sql::factory()->getArray('SELECT data FROM rex_article_slice WHERE id = ?', [$first->id])[0]['data'];
        $set($first, 'data', '{"headline": "changed"}');
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1), 'data');
        $set($first, 'data', $data);
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        $set($first, 'status', 0);
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1), 'status');
        $set($first, 'status', 1);

        $set($first, 'module', 'other');
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1), 'module');
        $set($first, 'module', 'test_fields');

        // both slices, so that their order stays the same
        $set($first, 'content_section_id', 2);
        $set($second, 'content_section_id', 2);
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1), 'content section');
        $set($first, 'content_section_id', 1);
        $set($second, 'content_section_id', 1);
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        // the same slices in another order
        $set($first, 'priority', 2);
        $set($second, 'priority', 1);
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1), 'order');
        $set($first, 'priority', 1);
        $set($second, 'priority', 2);
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        ContentHandler::deleteSlice($second->id);
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1), 'deleted slice');
    }

    public function testFindChangedFollowsTheContent(): void
    {
        $a = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ArticleRevision::prepare(self::ARTICLE, 1);
        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK)[0];

        self::assertSame([], ArticleRevision::findChanged(1, self::ARTICLE));

        ContentHandler::editSlice($work->id, ['headline' => 'b']);
        self::assertSame([self::ARTICLE], self::ids(ArticleRevision::findChanged(1, self::ARTICLE)));

        // taken back
        ContentHandler::editSlice($work->id, ['headline' => 'a']);
        self::assertSame([], ArticleRevision::findChanged(1, self::ARTICLE));

        // a change of the live revision opens the working version as well
        ContentHandler::editSlice($a->id, ['headline' => 'a2']);
        self::assertSame([self::ARTICLE], self::ids(ArticleRevision::findChanged(1, self::ARTICLE)));

        ArticleRevision::discard(self::ARTICLE, 1);
        self::assertSame([], ArticleRevision::findChanged(1, self::ARTICLE));

        ContentHandler::editSlice($work->id, ['headline' => 'c']);
        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));
        self::assertSame([], ArticleRevision::findChanged(1, self::ARTICLE));
    }

    public function testCopiedWorkingVersionKeepsItsLiveCounterparts(): void
    {
        Sql::factory()
            ->setTable('rex_article')
            ->setValues(['id' => self::COPY, 'parent_id' => null, 'priority' => 1, 'path' => '|'])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert();
        Sql::factory()
            ->setTable('rex_article_translation')
            ->setValues(['article_id' => self::COPY, 'language_id' => 1, 'name' => 'copy', 'status' => 1])
            ->insert();

        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b']);
        ArticleRevision::prepare(self::ARTICLE, 1);

        ContentHandler::copyContent(self::ARTICLE, self::COPY, 1, 1);

        $live = ArticleSlice::getSlicesForArticle(self::COPY, 1, ArticleRevision::LIVE);
        $liveIds = Sql::factory()->getArray('SELECT live_id FROM rex_article_slice WHERE article_id = ? AND revision = ? ORDER BY priority', [self::COPY, ArticleRevision::WORK]);
        self::assertSame([$live[0]->id, $live[1]->id], array_map(static fn (array $row): int => (int) $row['live_id'], $liveIds));

        $work = ArticleSlice::getSlicesForArticle(self::COPY, 1, ArticleRevision::WORK);
        ContentHandler::editSlice($work[0]->id, ['headline' => 'a2']);
        self::assertTrue(ArticleRevision::publish(self::COPY, 1));

        $published = ArticleSlice::getSlicesForArticle(self::COPY, 1, ArticleRevision::LIVE);
        self::assertSame([$live[0]->id, $live[1]->id], [$published[0]->id, $published[1]->id]);
    }

    public function testWorkingVersionWithoutSlicesEmptiesTheArticle(): void
    {
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);

        self::assertFalse(ArticleRevision::exists(self::ARTICLE, 1));
        ArticleRevision::prepare(self::ARTICLE, 1);
        self::assertTrue(ArticleRevision::exists(self::ARTICLE, 1));

        ContentHandler::deleteSlice(ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK)[0]->id);

        // the started working version stays empty instead of being filled from the live revision again
        ArticleRevision::prepare(self::ARTICLE, 1);
        self::assertSame([], $this->headlines(ArticleRevision::WORK));
        self::assertSame(['a'], $this->headlines(ArticleRevision::LIVE));
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1));
        self::assertSame([['articleId' => self::ARTICLE, 'languageId' => 1, 'user' => '', 'date' => '']], ArticleRevision::findChanged(1, self::ARTICLE));

        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));
        self::assertSame([], $this->headlines(ArticleRevision::LIVE));
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));

        // an article without content starts an empty working version, without changes
        ArticleRevision::prepare(self::ARTICLE, 1);
        self::assertFalse(ArticleRevision::hasChanges(self::ARTICLE, 1));
    }

    public function testFindChangedIsLimitedToTheArticlesTheUserMayEdit(): void
    {
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ArticleRevision::prepare(self::ARTICLE, 1);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b'], null, ArticleRevision::WORK);

        self::assertContains(self::ARTICLE, self::ids(ArticleRevision::findChanged(1)));
        self::assertSame([self::ARTICLE], self::ids(ArticleRevision::findChanged(1, self::ARTICLE)));
        // other language, other article
        self::assertSame([], ArticleRevision::findChanged(2_147_483_646, self::ARTICLE));
        self::assertSame([], ArticleRevision::findChanged(1, self::ARTICLE - 1));

        self::assertSame([self::ARTICLE], self::ids(ArticleRevision::findChanged(1, self::ARTICLE, $this->user('admin', admin: true))));
        // the article is on the root level (category 0)
        self::assertSame([self::ARTICLE], self::ids(ArticleRevision::findChanged(1, self::ARTICLE, $this->user('root', ['language' => 'all', 'structure' => '|0|']))));

        $withoutRole = $this->user('none');
        $otherCategory = $this->user('category', ['language' => 'all', 'structure' => '|2147483646|']);
        $otherLanguage = $this->user('language', ['language' => '|2147483646|', 'structure' => 'all']);
        foreach ([$withoutRole, $otherCategory, $otherLanguage] as $user) {
            self::assertSame([], ArticleRevision::findChanged(1, self::ARTICLE, $user), $user->login);
            self::assertNotContains(self::ARTICLE, self::ids(ArticleRevision::findChanged(1, user: $user)), $user->login);
        }
    }

    public function testPublishAndDiscardDispatchTheirExtensionPoints(): void
    {
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ArticleRevision::prepare(self::ARTICLE, 1);
        $events = $this->recordEvents();

        // nothing to publish: no event
        self::assertFalse(ArticleRevision::publish(self::ARTICLE, 1));
        self::assertSame([], $events->getArrayCopy());

        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b'], null, ArticleRevision::WORK);
        $events->exchangeArray([]);

        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));
        self::assertSame(['ART_CONTENT_UPDATED work_to_live', ArticleWorkVersionPublished::class], $events->getArrayCopy());

        $events->exchangeArray([]);
        ArticleRevision::discard(self::ARTICLE, 1);
        self::assertSame([ArticleWorkVersionDiscarded::class], $events->getArrayCopy());
    }

    public function testRestoredSnapshotGoesToTheWorkingVersion(): void
    {
        Core::setConfig('article_work_version', true);
        Core::setConfig('article_history', true);

        $a = ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b']);
        ArticleSliceHistory::makeSnapshot(self::ARTICLE, 1, 'slice_update');
        $historyDate = ArticleSliceHistory::getSnapshots(self::ARTICLE, 1)[0]['history_date'];

        // the live revision moved on since, and the working version holds a change of its own
        Sql::factory()->setQuery('UPDATE rex_article_slice SET data = ? WHERE id = ?', ['{"headline": "a1"}', $a->id]);
        ArticleRevision::prepare(self::ARTICLE, 1);
        $work = ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK);
        Sql::factory()->setQuery('UPDATE rex_article_slice SET data = ? WHERE id = ?', ['{"headline": "a2"}', $work[0]->id]);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'c'], null, ArticleRevision::WORK);

        $events = $this->recordEvents();
        self::assertTrue(ArticleSliceHistory::restoreSnapshot($historyDate, self::ARTICLE, 1));

        self::assertSame(['a1', 'b'], $this->headlines(ArticleRevision::LIVE));
        self::assertSame(['a', 'b'], $this->headlines(ArticleRevision::WORK));
        self::assertTrue(ArticleRevision::hasChanges(self::ARTICLE, 1));
        self::assertSame(['ART_CONTENT_UPDATED snapshot_restored'], $events->getArrayCopy());
        // the slices of the working version are updated in place
        self::assertSame($work[0]->id, ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK)[0]->id);

        // the replaced changes are saved as a state of the working version, apart from the versions of the live revision
        self::assertCount(1, ArticleSliceHistory::getSnapshots(self::ARTICLE, 1));
        $drafts = $this->drafts();
        self::assertSame(['work_restore'], array_map(static fn (array $snapshot): string => $snapshot['history_type'], $drafts));

        // … and can be brought back
        self::assertTrue(ArticleSliceHistory::restoreSnapshot($drafts[0]['history_date'], self::ARTICLE, 1, ArticleRevision::WORK));
        self::assertSame(['a2', 'b', 'c'], $this->headlines(ArticleRevision::WORK));
        self::assertSame(['a1', 'b'], $this->headlines(ArticleRevision::LIVE));
        self::assertSame($work[0]->id, ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::WORK)[0]->id);

        // publishing keeps the ids of the live slices and ends the saved states of the working version
        self::assertTrue(ArticleRevision::publish(self::ARTICLE, 1));
        self::assertSame(['a2', 'b', 'c'], $this->headlines(ArticleRevision::LIVE));
        self::assertSame($a->id, ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, ArticleRevision::LIVE)[0]->id);
        self::assertSame([], $this->drafts());
    }

    public function testDiscardedChangesAreSavedInTheHistory(): void
    {
        Core::setConfig('article_work_version', true);
        Core::setConfig('article_history', true);

        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ArticleRevision::prepare(self::ARTICLE, 1);

        // nothing to save without changes
        ArticleRevision::discard(self::ARTICLE, 1);
        self::assertSame([], $this->drafts());

        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b'], null, ArticleRevision::WORK);
        ArticleRevision::discard(self::ARTICLE, 1);

        self::assertSame(['a'], $this->headlines(ArticleRevision::WORK));
        $drafts = $this->drafts();
        self::assertSame(['work_discard'], array_map(static fn (array $snapshot): string => $snapshot['history_type'], $drafts));

        self::assertTrue(ArticleSliceHistory::restoreSnapshot($drafts[0]['history_date'], self::ARTICLE, 1, ArticleRevision::WORK));
        self::assertSame(['a', 'b'], $this->headlines(ArticleRevision::WORK));
        self::assertSame(['a'], $this->headlines(ArticleRevision::LIVE));
    }

    public function testSavedStateOfTheWorkingVersionNeedsTheWorkVersion(): void
    {
        Core::setConfig('article_work_version', true);
        Core::setConfig('article_history', true);

        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'a']);
        ArticleRevision::prepare(self::ARTICLE, 1);
        ContentHandler::addSlice(self::ARTICLE, 1, 1, 'test_fields', ['headline' => 'b'], null, ArticleRevision::WORK);
        ArticleRevision::discard(self::ARTICLE, 1);
        $historyDate = $this->drafts()[0]['history_date'];

        Core::setConfig('article_work_version', false);

        self::assertFalse(ArticleSliceHistory::restoreSnapshot($historyDate, self::ARTICLE, 1, ArticleRevision::WORK));
        self::assertSame(['a'], $this->headlines(ArticleRevision::LIVE));
    }

    /** @return list<array{history_date: string, history_type: string, history_user: string, revision: int}> */
    private function drafts(): array
    {
        return array_values(array_filter(
            ArticleSliceHistory::getSnapshots(self::ARTICLE, 1, true),
            static fn (array $snapshot): bool => ArticleRevision::WORK === $snapshot['revision'],
        ));
    }

    /**
     * @param list<array{articleId: int, languageId: int, user: string, date: string}> $versions
     * @return list<int>
     */
    private static function ids(array $versions): array
    {
        return array_map(static fn (array $version): int => $version['articleId'], $versions);
    }

    /** @param array<string, string>|null $perms complex perms of a role of the user, `null` for none */
    private function user(string $key, ?array $perms = null, bool $admin = false): User
    {
        $login = self::USER . '_' . $key;

        $userId = Sql::factory()
            ->setTable('rex_user')
            ->setValues(['login' => $login, 'name' => $login, 'status' => 1, 'admin' => (int) $admin])
            ->addGlobalCreateFields()
            ->addGlobalUpdateFields()
            ->insert()
            ->getLastId();

        if (null !== $perms) {
            $roleId = Sql::factory()
                ->setTable('rex_user_role')
                ->setValue('name', $login)
                ->setArrayValue('perms', ['general' => '', 'options' => '', 'extras' => ''] + $perms)
                ->addGlobalCreateFields()
                ->addGlobalUpdateFields()
                ->insert()
                ->getLastId();
            Sql::factory()->setTable('rex_user_role_assignment')->setValues(['user_id' => $userId, 'role_id' => $roleId])->insert();
        }

        return $this->users[] = User::fromSql(Sql::factory()->setQuery('SELECT * FROM rex_user WHERE id = ?', [$userId]));
    }

    /** @return ArrayObject<int, string> names of the dispatched extension points, with the action of `ART_CONTENT_UPDATED` */
    private function recordEvents(): ArrayObject
    {
        /** @var ArrayObject<int, string> $events */
        $events = new ArrayObject();

        Extension::register(
            [ArticleContentUpdated::NAME, ArticleWorkVersionPublished::class, ArticleWorkVersionDiscarded::class],
            static function (ExtensionPoint $ep) use ($events): void {
                $events->append($ep instanceof ArticleContentUpdated ? $ep->name . ' ' . $ep->action : $ep->name);
            },
        );

        return $events;
    }

    /** @return list<mixed> */
    private function headlines(int $revision): array
    {
        return array_map(
            static fn (ArticleSlice $slice): mixed => $slice->data['headline'] ?? null,
            ArticleSlice::getSlicesForArticle(self::ARTICLE, 1, $revision),
        );
    }
}
