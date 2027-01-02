<?php

namespace Redaxo\Core\Content;

use Redaxo\Core\Content\Exception\ArticleNotFoundException;
use Redaxo\Core\Content\Exception\InvalidModuleValuesException;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Content\ExtensionPoint\ArticleSlicesCopying;
use Redaxo\Core\Content\ExtensionPoint\SliceAdding;
use Redaxo\Core\Content\ExtensionPoint\SliceDeleting;
use Redaxo\Core\Content\ExtensionPoint\SliceMoving;
use Redaxo\Core\Content\ExtensionPoint\SliceUpdating;
use Redaxo\Core\Core;
use Redaxo\Core\Database\DatabaseUtil;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Exception\RuntimeException;
use Redaxo\Core\Exception\UserMessageException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Type;

use function function_exists;
use function sprintf;

final class ContentHandler
{
    private function __construct() {}

    /**
     * Checks whether the slices of the given revision may be changed directly.
     *
     * With the work version enabled, the slices of the live revision are not changed directly: they are edited in the
     * working version, which is published as a whole (see `canPublish()`).
     *
     * @internal
     */
    public static function canEditRevision(int $revision): bool
    {
        return ArticleRevision::LIVE !== $revision || !Core::getConfig('article_work_version', false);
    }

    /**
     * Checks whether the user may replace the live revision as a whole, by publishing the working version or by
     * restoring a version of the history.
     *
     * @internal
     */
    public static function canPublish(User $user): bool
    {
        return !Core::getConfig('article_work_version', false) || $user->hasPerm('version[live_version]');
    }

    /**
     * Adds a slice, with the same checks and module hooks as in the backend.
     *
     * Permissions are not checked, neither whether the template and the category allow the module.
     *
     * @param array<string, mixed> $values the values of the module fields in their stored representation, keyed by
     *     storage key; the other fields get their default
     * @param int|null $priority `null` to append the slice to the content section
     *
     * @throws UserMessageException if the module does not exist
     * @throws InvalidModuleValuesException
     */
    public static function addSlice(int $articleId, int $languageId, int $contentSectionId, string $moduleKey, array $values = [], ?int $priority = null, int $revision = 0): ArticleSlice
    {
        if (null === $priority) {
            $prevSlice = Sql::factory();
            $prevSlice->setQuery(
                'SELECT MAX(priority) as priority FROM rex_article_slice WHERE article_id = ? AND language_id = ? AND content_section_id = ? AND revision = ?',
                [$articleId, $languageId, $contentSectionId, $revision],
            );

            $priority = ($prevSlice->getNullableIntValue('priority') ?? 0) + 1;
        }

        $module = self::requireModule(ArticleSlice::forNewSlice($articleId, $languageId, $contentSectionId, $moduleKey, $priority, $revision));
        $module->assignValues($values);

        return self::saveModule($module);
    }

    /**
     * Verschiebt einen Slice.
     *
     * @throws UserMessageException
     */
    public static function moveSlice(int $sliceId, int $languageId, SliceMoveDirection $direction): ArticleSlice
    {
        // ctype beachten
        // verschieben / vertauschen
        // article regenerieren.

        // check if slice id is valid
        $CM = Sql::factory();
        $CM->setQuery('select * from rex_article_slice where id=? and language_id=?', [$sliceId, $languageId]);
        if (1 != $CM->getRows()) {
            throw new UserMessageException(I18n::msg('slice_not_found'));
        }

        // origin value for later success-check
        $oldPriority = $CM->getIntValue('priority');

        // prepare sql for later saving
        $upd = Sql::factory();
        $upd->setTable('rex_article_slice');
        $upd->setWhere([
            'id' => $sliceId,
        ]);

        // some vars for later use
        $articleId = $CM->getIntValue('article_id');
        $ctype = $CM->getIntValue('content_section_id');
        $sliceRevision = $CM->getIntValue('revision');

        Extension::dispatch(new SliceMoving(ArticleSlice::fromSql($CM), $direction));

        if (SliceMoveDirection::Up === $direction) {
            $upd->setValue('priority', $oldPriority - 1);
            $updSort = 'DESC';
        } else {
            $upd->setValue('priority', $oldPriority + 1);
            $updSort = 'ASC';
        }
        $upd->addGlobalUpdateFields(self::getUser());
        $upd->update();

        DatabaseUtil::organizePriorities(
            'rex_article_slice',
            'priority',
            'article_id=' . $articleId . ' AND language_id=' . $languageId . ' AND content_section_id=' . $ctype . ' AND revision=' . $sliceRevision,
            'priority, id = ' . $sliceId . ' ' . $updSort . ', id',
        );

        // check if the slice moved at all (first cannot be moved up, last not down)
        $CM->setQuery('select * from rex_article_slice where id=? and language_id=?', [$sliceId, $languageId]);
        $newPriority = $CM->getIntValue('priority');
        if ($oldPriority === $newPriority) {
            throw new UserMessageException(I18n::msg('slice_moved_error'));
        }

        ArticleCache::deleteContent($articleId, $languageId);

        $article = Article::require($articleId, $languageId);
        $slice = Type::notNull(ArticleSlice::getArticleSliceById($sliceId, $languageId, $sliceRevision));
        Extension::dispatch(new ArticleContentUpdated($article, 'slice_moved', $slice));

        return $slice;
    }

    /**
     * Deletes a slice.
     *
     * @throws UserMessageException
     */
    public static function deleteSlice(int $sliceId): void
    {
        $curr = Sql::factory();
        $curr->setQuery('SELECT * FROM rex_article_slice WHERE id=?', [$sliceId]);
        if (1 != $curr->getRows()) {
            throw new UserMessageException(I18n::msg('slice_not_found'));
        }

        $slice = ArticleSlice::fromSql($curr);

        Extension::dispatch(new SliceDeleting($slice));

        $del = Sql::factory();
        $del->setQuery('DELETE FROM rex_article_slice WHERE id=?', [$sliceId]);

        // reorg remaining slices
        DatabaseUtil::organizePriorities(
            'rex_article_slice',
            'priority',
            'article_id=' . $slice->articleId . ' AND language_id=' . $slice->languageId . ' AND content_section_id=' . $slice->contentSectionId . ' AND revision=' . $slice->revision,
            'priority',
        );

        ArticleCache::deleteContent($slice->articleId, $slice->languageId);

        $article = Article::require($slice->articleId, $slice->languageId);

        Extension::dispatch(new ArticleContentUpdated($article, 'slice_deleted', $slice));
    }

    /** @throws UserMessageException */
    public static function changeSliceStatus(int $sliceId, int $status): ArticleSlice
    {
        $sql = Sql::factory();
        $sql->setQuery('SELECT article_id, language_id, revision FROM rex_article_slice WHERE id = ?', [$sliceId]);

        if (!$sql->getRows()) {
            throw new UserMessageException(I18n::msg('slice_not_found'));
        }

        $article = Article::require($sql->getIntValue('article_id'), $sql->getIntValue('language_id'));
        $revision = $sql->getIntValue('revision');

        $sql->setTable('rex_article_slice');
        $sql->setWhere(['id' => $sliceId]);
        $sql->setValue('status', $status);
        $sql->update();

        ArticleCache::deleteContent($article->id, $article->languageId);

        $slice = Type::notNull(ArticleSlice::getArticleSliceById($sliceId, $article->languageId, $revision));

        Extension::dispatch(new ArticleContentUpdated($article, 'slice_status', $slice));

        return $slice;
    }

    /**
     * Changes the values of a slice, with the same checks and module hooks as in the backend.
     *
     * Permissions are not checked, neither whether the revision may be edited directly.
     *
     * All fields have to be valid, not only the given ones: a stored value that no longer fits its field (e.g. after
     * lowering its maximum) is an error, too.
     *
     * @param array<string, mixed> $values the values to change in their stored representation, keyed by storage key;
     *     the other fields keep their value, so pass the empty value to clear a field
     *
     * @throws UserMessageException if the slice or its module does not exist
     * @throws InvalidModuleValuesException
     */
    public static function editSlice(int $sliceId, array $values): ArticleSlice
    {
        $sql = Sql::factory();
        $sql->setQuery('SELECT * FROM rex_article_slice WHERE id = ?', [$sliceId]);

        if (1 !== $sql->getRows()) {
            throw new UserMessageException(I18n::msg('slice_not_found'));
        }

        $module = self::requireModule(ArticleSlice::fromSql($sql));
        $module->assignValues($values);

        return self::saveModule($module);
    }

    /**
     * Saves the slice of the module with the current field values, which have to be validated before.
     *
     * A slice without id is added at its priority, otherwise only the field values are updated.
     *
     * @internal
     */
    public static function saveModule(Module $module): ArticleSlice
    {
        $module->beforeSave();

        $slice = $module->slice;
        $sliceId = $slice->id;
        $isNew = 0 === $sliceId;

        $sql = Sql::factory();
        $sql->setTable('rex_article_slice');
        $sql->setValue('data', $module->encodeData());
        $sql->addGlobalUpdateFields(self::getUser());

        if ($isNew) {
            Extension::dispatch(new SliceAdding(Article::require($slice->articleId, $slice->languageId), $slice->contentSectionId, $slice->moduleKey, $slice->revision));

            $sql->setValue('article_id', $slice->articleId);
            $sql->setValue('language_id', $slice->languageId);
            $sql->setValue('content_section_id', $slice->contentSectionId);
            $sql->setValue('module', $slice->moduleKey);
            $sql->setValue('revision', $slice->revision);
            $sql->setValue('priority', max(1, $slice->priority));
            $sql->addGlobalCreateFields(self::getUser());
            $sql->insert();
            $sliceId = $sql->getLastId();

            DatabaseUtil::organizePriorities(
                'rex_article_slice',
                'priority',
                'article_id=' . $slice->articleId . ' AND language_id=' . $slice->languageId . ' AND content_section_id=' . $slice->contentSectionId . ' AND revision=' . $slice->revision,
                'priority, id = ' . $sliceId . ' DESC, id',
            );

            ArticleCache::delete($slice->articleId, $slice->languageId);
        } else {
            // a separate object, as the module of `$slice` already holds the new values
            Extension::dispatch(new SliceUpdating(Type::notNull(ArticleSlice::getArticleSliceById($sliceId, $slice->languageId, $slice->revision))));

            $sql->setWhere(['id' => $sliceId]);
            $sql->update();

            ArticleCache::deleteContent($slice->articleId, $slice->languageId);
        }

        $saved = Type::notNull(ArticleSlice::getArticleSliceById($sliceId, $slice->languageId, $slice->revision));
        ArticleSliceReference::update($saved);

        Extension::dispatch(new ArticleContentUpdated(
            Article::require($saved->articleId, $saved->languageId),
            $isNew ? 'slice_added' : 'slice_updated',
            $saved,
        ));

        Module::of($saved)->afterSave();

        return $saved;
    }

    /**
     * Kopiert die Inhalte eines Artikels in einen anderen Artikel.
     *
     * @param int|null $revision If null, slices of all revisions are copied
     * @param bool $overwrite If true, existing content in target language will be deleted before copying
     *
     * @throws UserMessageException
     */
    public static function copyContent(int $fromId, int $toId, int $fromLanguageId = 1, int $toLanguageId = 1, ?int $revision = null, bool $overwrite = false): void
    {
        if ($fromId == $toId && $fromLanguageId == $toLanguageId) {
            throw new UserMessageException(I18n::msg('content_errorcopy'));
        }

        $gc = Sql::factory();
        if (null === $revision) {
            $gc->setQuery('select * from rex_article_slice where article_id=? and language_id=? order by priority, id', [$fromId, $fromLanguageId]);
        } else {
            $gc->setQuery('select * from rex_article_slice where article_id=? and language_id=? and revision=? order by priority, id', [$fromId, $fromLanguageId, $revision]);
        }

        Extension::dispatch(new ArticleSlicesCopying(
            Article::require($toId, $toLanguageId),
            Article::require($fromId, $fromLanguageId),
            $revision,
            $overwrite,
        ));

        // Wenn Überschreiben aktiviert ist, lösche zuerst den bestehenden Inhalt
        if ($overwrite) {
            $sql = Sql::factory();
            if (null === $revision) {
                $sql->setQuery('DELETE FROM rex_article_slice WHERE article_id=? AND language_id=?', [$toId, $toLanguageId]);
            } else {
                $sql->setQuery('DELETE FROM rex_article_slice WHERE article_id=? AND language_id=? AND revision=?', [$toId, $toLanguageId, $revision]);
            }
        }

        $ins = Sql::factory();
        // $ins->setDebug();
        $ctypes = [];

        $cols = Sql::factory();
        // $cols->setDebug();
        $cols->setQuery('SHOW COLUMNS FROM rex_article_slice');

        $maxPriorityRaw = Sql::factory()->getArray(
            'SELECT `content_section_id`, `revision`, MAX(`priority`) as max FROM rex_article_slice WHERE `article_id` = :to_id AND `language_id` = :to_language GROUP BY `content_section_id`, `revision`',
            ['to_id' => $toId, 'to_language' => $toLanguageId],
        );
        $maxPriority = [];
        foreach ($maxPriorityRaw as $row) {
            $maxPriority[(int) $row['content_section_id']][(int) $row['revision']] = (int) $row['max'];
        }

        $user = self::getUser();

        // id of the source slice => id of its copy, and the live counterparts of the copied slices of the working version
        $copies = [];
        $liveIds = [];

        foreach ($gc as $slice) {
            foreach ($cols as $col) {
                $colname = $col->getStringValue('Field');
                if ('language_id' == $colname) {
                    $value = $toLanguageId;
                } elseif ('article_id' == $colname) {
                    $value = $toId;
                } elseif ('live_id' == $colname) {
                    // set below to the copy of the live counterpart, if it is copied as well
                    $value = null;
                } elseif ('priority' == $colname) {
                    $contentSectionId = $slice->getIntValue('content_section_id');
                    $value = $slice->getIntValue($colname) + ($maxPriority[$contentSectionId][$slice->getIntValue('revision')] ?? 0);
                } else {
                    $value = $slice->getValue($colname);
                }

                // collect all affected ctypes
                if ('content_section_id' == $colname) {
                    $ctypes[(int) $value][$slice->getIntValue('revision')] = true;
                }

                if ('id' != $colname) {
                    $ins->setValue($colname, $value);
                }
            }

            $ins->addGlobalUpdateFields($user);
            $ins->addGlobalCreateFields($user);
            $ins->setTable('rex_article_slice');
            $ins->insert();

            $copies[$slice->getIntValue('id')] = $ins->getLastId();
            if (null !== $liveId = $slice->getNullableIntValue('live_id')) {
                $liveIds[$ins->getLastId()] = $liveId;
            }

            ArticleSliceReference::copy($slice->getIntValue('id'), $ins->getLastId());
        }

        foreach ($liveIds as $copyId => $liveId) {
            if (isset($copies[$liveId])) {
                Sql::factory()->setQuery('UPDATE rex_article_slice SET live_id = ? WHERE id = ?', [$copies[$liveId], $copyId]);
            }
        }

        foreach ($ctypes as $ctype => $revisions) {
            foreach ($revisions as $revision => $_) {
                // reorg slices
                DatabaseUtil::organizePriorities(
                    'rex_article_slice',
                    'priority',
                    'article_id=' . $toId . ' AND language_id=' . $toLanguageId . ' AND content_section_id=' . $ctype . ' AND revision=' . $revision,
                    'priority, id',
                );
            }
        }

        ArticleCache::deleteContent($toId, $toLanguageId);

        $article = Article::require($toId, $toLanguageId);
        Extension::dispatch(new ArticleContentUpdated($article, 'content_copied'));
    }

    /** Generates the article content cache, for one language or for all of them. */
    public static function generateArticleContent(int $articleId, ?int $onlyLanguageId = null): void
    {
        foreach (Language::getAllIds() as $languageId) {
            if (null !== $onlyLanguageId && $languageId != $onlyLanguageId) {
                continue;
            }

            try {
                $CONT = new ArticleContentBase($articleId, $languageId);

                $CONT->eval = false; // Content nicht ausführen, damit in Cachedatei gespeichert werden kann
                $articleContent = $CONT->renderContent();
            } catch (ArticleNotFoundException $e) {
                // renderContent() cannot throw here (modules are not executed while eval is off),
                // so this only covers a non-existent article from the constructor
                throw new RuntimeException(sprintf('Article %d (language %d) does not exist.', $articleId, $languageId), previous: $e);
            }

            // --------------------------------------------------- Artikelcontent speichern
            $articleContentFile = Path::coreCache('structure/' . $articleId . '.' . $languageId . '.content');

            if (!File::put($articleContentFile, $articleContent)) {
                throw new RuntimeException(sprintf('Article %d could not be generated, check the directory permissions for "%s".', $articleId, Path::coreCache('structure/')));
            }

            if (function_exists('opcache_invalidate')) {
                opcache_invalidate($articleContentFile);
            }
        }
    }

    /** @throws UserMessageException */
    private static function requireModule(ArticleSlice $slice): Module
    {
        if (!Module::exists($slice->moduleKey)) {
            throw new UserMessageException(I18n::msg('module_not_found'));
        }

        return Module::of($slice);
    }

    private static function getUser(): string
    {
        return Core::getUser()->login ?? Core::getEnvironment()->value;
    }
}
