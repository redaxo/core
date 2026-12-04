<?php

namespace Redaxo\Core\Content;

use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Content\ExtensionPoint\ArticleWorkVersionDiscarded;
use Redaxo\Core\Content\ExtensionPoint\ArticleWorkVersionPublished;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Database\Table;
use Redaxo\Core\Exception\RuntimeException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Security\User;

use function array_key_exists;
use function array_keys;
use function in_array;
use function sprintf;
use function usort;

/**
 * The working version of the articles: with `article_work_version` enabled, the content is edited in the working
 * revision and reaches the live revision by publishing.
 *
 * The slices of the working revision point to their live counterpart (`live_id`), so that both directions update the
 * known slices in place and the live slices keep their ids.
 *
 * A working version exists as soon as it has been started (`rex_article_translation.work_version`) or has slices.
 * Without slices it is empty then, so an article can be published without content.
 */
final class ArticleRevision
{
    public const int LIVE = 0; // live revision
    public const int WORK = 1; // working copy

    /** Columns that identify a slice and its revision, everything else is content that is transferred */
    private const array IDENTITY_COLUMNS = ['id', 'article_id', 'language_id', 'revision', 'live_id'];

    private function __construct() {}

    /** Starts the working version with the content of the live revision, unless it exists already. */
    public static function prepare(int $articleId, int $languageId): void
    {
        if (self::exists($articleId, $languageId)) {
            return;
        }

        self::locked($articleId, $languageId, static function () use ($articleId, $languageId): void {
            if (!self::exists($articleId, $languageId)) {
                self::sync($articleId, $languageId, self::LIVE, self::WORK);
                self::start($articleId, $languageId);
            }
        });
    }

    /** Whether the working version has been started, it may be empty. */
    public static function exists(int $articleId, int $languageId): bool
    {
        return [] !== Sql::factory()->getArray(
            'SELECT 1 FROM rex_article_translation WHERE article_id = ? AND language_id = ? AND work_version = 1 LIMIT 1',
            [$articleId, $languageId],
        ) || self::hasSlices($articleId, $languageId, self::WORK);
    }

    /** Whether the working version holds changes that are not published yet. */
    public static function isOpen(int $articleId, int $languageId): bool
    {
        return [] !== self::findOpen($languageId, $articleId);
    }

    /**
     * Returns the working versions with unpublished changes, the most recently edited first.
     *
     * @param User|null $user limits the result to the articles the user may edit
     * @return list<array{articleId: int, languageId: int, user: string, date: string}> with the user and the date of
     *     the last change of a slice of the working version, both empty if it has no slices
     */
    public static function findOpen(?int $languageId = null, ?int $articleId = null, ?User $user = null): array
    {
        $where = '';
        $params = [];
        if (null !== $languageId) {
            $where .= ' AND slice.language_id = ?';
            $params[] = $languageId;
        }
        if (null !== $articleId) {
            $where .= ' AND slice.article_id = ?';
            $params[] = $articleId;
        }

        // the content of the slices is compared by a hash computed in the database, so it is not transferred
        $rows = Sql::factory()->getArray('
            SELECT
                slice.article_id, slice.language_id, slice.revision, slice.updatedate, slice.updateuser,
                MD5(CONCAT_WS("|", slice.content_section_id, slice.module, slice.status, IFNULL(slice.data, ""))) AS hash
            FROM rex_article_slice slice
            JOIN (
                SELECT article_id, language_id FROM rex_article_translation WHERE work_version = 1
                UNION
                SELECT article_id, language_id FROM rex_article_slice WHERE revision = ' . self::WORK . '
            ) work ON work.article_id = slice.article_id AND work.language_id = slice.language_id
            WHERE 1 = 1' . $where . '
            ORDER BY slice.content_section_id, slice.priority, slice.id
        ', $params);

        $versions = [];
        foreach ($rows as $row) {
            $rowArticleId = (int) $row['article_id'];
            $rowLanguageId = (int) $row['language_id'];
            $key = $rowArticleId . '-' . $rowLanguageId;
            $versions[$key] ??= [
                'articleId' => $rowArticleId,
                'languageId' => $rowLanguageId,
                'user' => '',
                'date' => '',
                'hashes' => [self::LIVE => [], self::WORK => []],
            ];
            $versions[$key]['hashes'][(int) $row['revision']][] = (string) $row['hash'];

            if (self::WORK === (int) $row['revision'] && (string) $row['updatedate'] > $versions[$key]['date']) {
                $versions[$key]['user'] = (string) $row['updateuser'];
                $versions[$key]['date'] = (string) $row['updatedate'];
            }
        }

        $open = [];
        foreach ($versions as $version) {
            if ($version['hashes'][self::WORK] === $version['hashes'][self::LIVE]) {
                continue;
            }
            if ($user && !self::canEdit($user, $version['articleId'], $version['languageId'])) {
                continue;
            }

            unset($version['hashes']);
            $open[] = $version;
        }

        usort($open, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        return $open;
    }

    /**
     * Transfers the working version to the live revision.
     *
     * With the history enabled, the live revision is saved before, and the saved states of the working version are
     * removed: they end with its publication.
     *
     * @return bool `false` if there is nothing to publish
     */
    public static function publish(int $articleId, int $languageId): bool
    {
        if (!self::isOpen($articleId, $languageId)) {
            return false;
        }

        // before the transaction: the history brings its table in line, and DDL commits implicitly
        if (true === Core::getConfig('article_history', false)) {
            ArticleSliceHistory::makeSnapshot($articleId, $languageId, 'work_to_live');
        }

        $published = self::locked($articleId, $languageId, static function () use ($articleId, $languageId): bool {
            if (!self::isOpen($articleId, $languageId)) {
                return false;
            }

            self::sync($articleId, $languageId, self::WORK, self::LIVE);
            ArticleSliceHistory::clearWorkSnapshots($articleId, $languageId);

            return true;
        });

        if ($published && $article = Article::get($articleId, $languageId)) {
            Extension::dispatch(new ArticleContentUpdated($article, 'work_to_live'));
            Extension::dispatch(new ArticleWorkVersionPublished($article));
        }

        return $published;
    }

    /**
     * Replaces the working version by the content of the live revision.
     *
     * With the history enabled, the discarded changes are saved before.
     */
    public static function discard(int $articleId, int $languageId): void
    {
        self::saveSnapshot($articleId, $languageId, 'work_discard');

        self::locked($articleId, $languageId, static function () use ($articleId, $languageId): void {
            self::sync($articleId, $languageId, self::LIVE, self::WORK);
            self::start($articleId, $languageId);
        });

        if ($article = Article::get($articleId, $languageId)) {
            Extension::dispatch(new ArticleWorkVersionDiscarded($article));
        }
    }

    /**
     * Replaces the working version by the slices of a snapshot of the history, the live revision stays as it is.
     *
     * The slices keep their counterparts in the live revision, as far as these still exist. With the history enabled,
     * the replaced changes are saved before.
     *
     * @internal
     *
     * @param list<array<string, scalar|null>> $slices records of the history
     * @param self::LIVE|self::WORK $revision revision the snapshot was taken from
     */
    public static function restore(int $articleId, int $languageId, array $slices, int $revision): void
    {
        self::saveSnapshot($articleId, $languageId, 'work_restore');

        self::locked($articleId, $languageId, static function () use ($articleId, $languageId, $slices, $revision): void {
            $query = 'SELECT id, live_id FROM rex_article_slice WHERE article_id = ? AND language_id = ? AND revision = ?';

            $live = [];
            foreach (Sql::factory()->getArray($query, [$articleId, $languageId, self::LIVE]) as $slice) {
                $live[(int) $slice['id']] = true;
            }

            $obsolete = [];
            $counterparts = [];
            foreach (Sql::factory()->getArray($query, [$articleId, $languageId, self::WORK]) as $slice) {
                $obsolete[(int) $slice['id']] = true;
                if (null !== $slice['live_id']) {
                    $counterparts[(int) $slice['live_id']] = (int) $slice['id'];
                }
            }

            $columns = Table::get('rex_article_slice')->getColumns();

            foreach ($slices as $slice) {
                $sliceId = (int) $slice['slice_id'];
                $liveId = self::LIVE === $revision ? $sliceId : (int) $slice['live_id'];
                $liveId = array_key_exists($liveId, $live) ? $liveId : null;

                // the slice of the working version that belongs to the same live slice, or that was saved itself
                $targetId = null === $liveId ? null : $counterparts[$liveId] ?? null;
                if (null === $targetId && self::WORK === $revision) {
                    $targetId = $sliceId;
                }

                $sql = Sql::factory()->setTable('rex_article_slice');
                foreach ($columns as $column) {
                    if (!in_array($column->name, self::IDENTITY_COLUMNS, true)) {
                        $sql->setValue($column->name, $slice[$column->name]);
                    }
                }
                $sql->setValue('live_id', $liveId);

                if (null !== $targetId && array_key_exists($targetId, $obsolete)) {
                    unset($obsolete[$targetId]);
                    $sql->setWhere(['id' => $targetId])->update();
                } else {
                    $sql->setValue('article_id', $articleId);
                    $sql->setValue('language_id', $languageId);
                    $sql->setValue('revision', self::WORK);
                    $sql->insert();
                    $targetId = $sql->getLastId();
                }

                if ($restored = ArticleSlice::getArticleSliceById($targetId, $languageId, self::WORK)) {
                    ArticleSliceReference::update($restored);
                }
            }

            if ($obsolete) {
                $sql = Sql::factory();
                $sql->setQuery('DELETE FROM rex_article_slice WHERE id IN (' . $sql->in(array_keys($obsolete)) . ')');
            }

            self::start($articleId, $languageId);
            ArticleCache::deleteContent($articleId, $languageId);
        });
    }

    /** Marks the working version as started, so that it is not filled from the live revision when it has no slices. */
    private static function start(int $articleId, int $languageId): void
    {
        Sql::factory()->setQuery('UPDATE rex_article_translation SET work_version = 1 WHERE article_id = ? AND language_id = ?', [$articleId, $languageId]);
    }

    private static function canEdit(User $user, int $articleId, int $languageId): bool
    {
        $article = Article::get($articleId, $languageId);

        return $article
            && $user->getComplexPerm('language')->hasPerm($languageId)
            && $user->getComplexPerm('structure')->hasCategoryPerm($article->categoryId);
    }

    /** Saves the unpublished changes of the working version in the history, before they are replaced. */
    private static function saveSnapshot(int $articleId, int $languageId, string $historyType): void
    {
        // not within the transaction: the history brings its table in line, and DDL commits implicitly
        if (true === Core::getConfig('article_history', false) && self::isOpen($articleId, $languageId)) {
            ArticleSliceHistory::makeSnapshot($articleId, $languageId, $historyType, self::WORK);
        }
    }

    private static function hasSlices(int $articleId, int $languageId, int $revision): bool
    {
        return [] !== Sql::factory()->getArray(
            'SELECT 1 FROM rex_article_slice WHERE article_id = ? AND language_id = ? AND revision = ? LIMIT 1',
            [$articleId, $languageId, $revision],
        );
    }

    /**
     * Brings the target revision in line with the source revision: the counterparts of the source slices are updated,
     * missing ones are added and the remaining slices of the target are deleted.
     *
     * @param self::LIVE|self::WORK $from
     * @param self::LIVE|self::WORK $to
     */
    private static function sync(int $articleId, int $languageId, int $from, int $to): void
    {
        $query = 'SELECT * FROM rex_article_slice WHERE article_id = ? AND language_id = ? AND revision = ? ORDER BY content_section_id, priority, id';
        $source = Sql::factory()->getArray($query, [$articleId, $languageId, $from]);
        $target = Sql::factory()->getArray($query, [$articleId, $languageId, $to]);

        // id of the source slice => id of its counterpart in the target
        $counterparts = [];
        foreach (self::WORK === $from ? $source : $target as $workSlice) {
            if (null === $workSlice['live_id']) {
                continue;
            }
            if (self::WORK === $from) {
                $counterparts[(int) $workSlice['id']] = (int) $workSlice['live_id'];
            } else {
                $counterparts[(int) $workSlice['live_id']] = (int) $workSlice['id'];
            }
        }

        $obsolete = [];
        foreach ($target as $slice) {
            $obsolete[(int) $slice['id']] = true;
        }

        foreach ($source as $slice) {
            $sourceId = (int) $slice['id'];
            $targetId = $counterparts[$sourceId] ?? null;

            $sql = Sql::factory()->setTable('rex_article_slice');
            foreach ($slice as $column => $value) {
                if (!in_array($column, self::IDENTITY_COLUMNS, true)) {
                    $sql->setValue($column, $value);
                }
            }

            if (null !== $targetId && array_key_exists($targetId, $obsolete)) {
                unset($obsolete[$targetId]);
                $sql->setWhere(['id' => $targetId])->update();
            } else {
                $sql->setValue('article_id', $articleId);
                $sql->setValue('language_id', $languageId);
                $sql->setValue('revision', $to);
                $sql->setValue('live_id', self::WORK === $to ? $sourceId : null);
                $sql->insert();
                $targetId = $sql->getLastId();

                if (self::WORK === $from) {
                    Sql::factory()->setQuery('UPDATE rex_article_slice SET live_id = ? WHERE id = ?', [$targetId, $sourceId]);
                }
            }

            ArticleSliceReference::replace($sourceId, $targetId);
        }

        if ($obsolete) {
            $sql = Sql::factory();
            $sql->setQuery('DELETE FROM rex_article_slice WHERE id IN (' . $sql->in(array_keys($obsolete)) . ')');
        }

        ArticleCache::deleteContent($articleId, $languageId);
    }

    /**
     * Runs the callback in a transaction and holds a lock on the versions of the article meanwhile, so that two
     * requests at a time don't add the slices twice.
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    private static function locked(int $articleId, int $languageId, callable $callback): mixed
    {
        $sql = Sql::factory();
        $lock = sprintf('rex_article_revision_%d_%d', $articleId, $languageId);

        if (1 !== (int) ($sql->getArray('SELECT GET_LOCK(?, 10) AS acquired', [$lock])[0]['acquired'] ?? 0)) {
            throw new RuntimeException(sprintf('The versions of article %d (language %d) are locked by another request.', $articleId, $languageId));
        }

        try {
            return $sql->transactional($callback);
        } finally {
            $sql->setQuery('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }
}
