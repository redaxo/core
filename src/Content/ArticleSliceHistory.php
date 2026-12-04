<?php

namespace Redaxo\Core\Content;

use DateTimeInterface;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Database\Table;
use Redaxo\Core\ExtensionPoint\Extension;

use function array_map;
use function count;
use function in_array;

final class ArticleSliceHistory
{
    private function __construct() {}

    /**
     * @return non-empty-string
     * @phpstandba-inference-placeholder 'rex_article_slice_history'
     */
    public static function getTable(): string
    {
        return 'rex_article_slice_history';
    }

    /**
     * Saves the slices of a revision.
     *
     * The history is the archive of the live revision. Of the working version only the changes that are about to be
     * replaced are saved (see `ArticleRevision`), until it is published.
     *
     * @param ArticleRevision::LIVE|ArticleRevision::WORK $revision
     */
    public static function makeSnapshot(int $articleId, int $languageId, string $historyType, int $revision = ArticleRevision::LIVE): void
    {
        self::checkTables();

        $historyDate = date(Sql::FORMAT_DATETIME);

        // Snapshots are identified by their date in seconds, so the first snapshot with rows in a second is kept
        // instead of mixing in later states (a snapshot of an article without slices has no rows and doesn't count).
        $sql = Sql::factory();
        $existing = $sql->getArray(
            'select 1 from ' . $sql->escapeIdentifier(self::getTable()) . ' where article_id=? and language_id=? and revision=? and history_date=? limit 1',
            [$articleId, $languageId, $revision, $historyDate],
        );
        if ($existing) {
            return;
        }

        $slices = Sql::factory()->getArray(
            'select * from rex_article_slice where article_id=? and language_id=? and revision=?',
            [
                $articleId,
                $languageId,
                $revision,
            ],
        );

        foreach ($slices as $slice) {
            $sql = Sql::factory();
            $sql->setTable(self::getTable());
            foreach ($slice as $k => $v) {
                if ('id' == $k) {
                    $sql->setValue('slice_id', $v);
                } else {
                    $sql->setValue($k, $v);
                }
            }
            $sql->setValue('history_type', $historyType);
            $sql->setValue('history_date', $historyDate);
            $sql->setValue('history_user', Core::getUser()->login ?? Core::getEnvironment()->value);
            $sql->insert();
        }
    }

    /**
     * @param bool $workVersion whether the saved states of the working version are included
     * @return list<array{history_date: string, history_type: string, history_user: string, revision: int}> newest first
     */
    public static function getSnapshots(int $articleId, int $languageId, bool $workVersion = false): array
    {
        $sql = Sql::factory();
        $snapshots = $sql->getArray(
            'select distinct history_date, history_type, history_user, revision from ' . $sql->escapeIdentifier(self::getTable()) . ' where article_id=? and language_id=? and revision in (' . $sql->in($workVersion ? [ArticleRevision::LIVE, ArticleRevision::WORK] : [ArticleRevision::LIVE]) . ') order by history_date desc, revision',
            [$articleId, $languageId],
        );

        return array_map(static fn (array $snapshot): array => [
            'history_date' => (string) $snapshot['history_date'],
            'history_type' => (string) $snapshot['history_type'],
            'history_user' => (string) $snapshot['history_user'],
            'revision' => (int) $snapshot['revision'],
        ], $snapshots);
    }

    /**
     * Restores a snapshot: with the work version enabled into the working version, so that it is published like any
     * other change, otherwise straight into the live revision.
     *
     * @param ArticleRevision::LIVE|ArticleRevision::WORK $revision revision the snapshot was taken from
     */
    public static function restoreSnapshot(string $historyDate, int $articleId, int $languageId, int $revision = ArticleRevision::LIVE): bool
    {
        self::checkTables();

        $article = Article::get($articleId, $languageId);
        if (!$article) {
            return false;
        }

        $workVersion = true === Core::getConfig('article_work_version', false);
        if (ArticleRevision::LIVE !== $revision && !$workVersion) {
            return false;
        }

        $sql = Sql::factory();
        $slices = $sql->getArray('select * from ' . $sql->escapeIdentifier(self::getTable()) . ' where article_id=? and language_id=? and revision=? and history_date=?', [$articleId, $languageId, $revision, $historyDate]);

        if (0 == count($slices)) {
            return false;
        }

        if ($workVersion) {
            ArticleRevision::restore($articleId, $languageId, $slices, $revision);

            Extension::dispatch(new ArticleContentUpdated($article, 'snapshot_restored'));

            return true;
        }

        self::makeSnapshot($articleId, $languageId, 'version set ' . $historyDate);

        $articleSlicesTable = Table::get('rex_article_slice');

        $sql = Sql::factory();
        $sql->setQuery('delete from rex_article_slice where article_id=? and language_id=? and revision=?', [$articleId, $languageId, 0]);

        foreach ($slices as $slice) {
            $sql = Sql::factory();
            $sql->setTable('rex_article_slice');

            $ignoreFields = ['id', 'slice_id', 'history_date', 'history_type', 'history_user'];
            foreach ($articleSlicesTable->getColumns() as $column) {
                $columnName = $column->name;
                if (!in_array($columnName, $ignoreFields)) {
                    $sql->setValue($columnName, $slice[$columnName]);
                }
            }

            $sql->insert();

            if ($slice = ArticleSlice::getArticleSliceById($sql->getLastId(), $languageId)) {
                ArticleSliceReference::update($slice);
            }
        }
        ArticleCache::delete($articleId, $languageId);

        Extension::dispatch(new ArticleContentUpdated($article, 'snapshot_restored'));

        return true;
    }

    /**
     * Removes the saved states of the working version of an article.
     *
     * @internal
     */
    public static function clearWorkSnapshots(int $articleId, int $languageId): void
    {
        $sql = Sql::factory();
        $sql->setQuery('delete from ' . $sql->escapeIdentifier(self::getTable()) . ' where article_id=? and language_id=? and revision=?', [$articleId, $languageId, ArticleRevision::WORK]);
    }

    /**
     * Query for the slices of a snapshot, in the shape of the regular slices query of the article content
     * (`ArticleSlicesQuery`) in the frontend.
     *
     * The slices keep their original ids, so that the id refers to the slice and not to the history record.
     * Like in the frontend, offline slices are left out.
     *
     * @internal
     *
     * @param ArticleRevision::LIVE|ArticleRevision::WORK $revision revision the snapshot was taken from
     */
    public static function getSlicesQuery(string $historyDate, int $articleId, int $languageId, int $revision = ArticleRevision::LIVE): string
    {
        self::checkTables();

        $sql = Sql::factory();
        $columns = [];
        foreach (Table::get('rex_article_slice')->getColumns() as $column) {
            if ('id' !== $column->name) {
                $columns[] = $sql->escapeIdentifier($column->name);
            }
        }

        $historyTable = $sql->escapeIdentifier(self::getTable());
        $columns = implode(', ', $columns);
        $historyDate = $sql->escape($historyDate);

        return <<<SQL
            SELECT
                rex_article_slice.*,
                rex_article.parent_id
            FROM (
                SELECT slice_id AS id, {$columns}
                FROM {$historyTable}
                WHERE history_date = {$historyDate} AND article_id = {$articleId} AND language_id = {$languageId}
                    AND revision = {$revision} AND status = 1
            ) AS rex_article_slice
            LEFT JOIN rex_article ON rex_article_slice.article_id = rex_article.id
            ORDER BY rex_article_slice.content_section_id, rex_article_slice.priority
            SQL;
    }

    public static function clearAllHistory(): void
    {
        $sql = Sql::factory();
        $sql->setQuery('delete from ' . $sql->escapeIdentifier(self::getTable()));
    }

    public static function clearHistoryByDate(DateTimeInterface $deleteDate): void
    {
        $sql = Sql::factory();
        $sql->setQuery('delete from ' . $sql->escapeIdentifier(self::getTable()) . ' where history_date < ?', [$deleteDate->format(Sql::FORMAT_DATETIME)]);
    }

    public static function checkTables(): void
    {
        $slicesTable = Table::get('rex_article_slice');
        $historyTable = Table::get(self::getTable());

        foreach ($slicesTable->getColumns() as $column) {
            if ('id' != strtolower($column->name)) {
                $historyTable->ensureColumn($column);
            }
        }

        $historyTable->alter();
    }
}
