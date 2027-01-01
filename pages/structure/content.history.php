<?php

use Redaxo\Core\Backend\ArticleHistory;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSliceHistory;
use Redaxo\Core\Content\HistoryLogin;
use Redaxo\Core\Core;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Message;
use Redaxo\Core\View\View;

use function Redaxo\Core\View\escape;

/**
 * Article history, opened in an overlay from the content page; included by content.php before the editor is built.
 *
 * @var Article $OOArt
 * @var int $articleId
 * @var int $languageId
 * @var int $categoryId
 */

echo View::title(I18n::msg('structure_history') . ': ' . escape($OOArt->name), '');

$user = Core::requireUser();
if (
    !$user->getComplexPerm('language')->hasPerm($languageId)
    || !$user->getComplexPerm('structure')->hasCategoryPerm($categoryId)
) {
    echo Message::warning(I18n::msg('no_rights_to_edit'));
    return;
}

$canRestore = $user->hasPerm('history[article_rollback]');
$workVersion = true === Core::getConfig('article_work_version', false);

// the restore form targets the whole window, so its result shows on the content page, the error as well
if ('restore' === Request::post('func', 'string')) {
    $message = match (true) {
        !CsrfToken::factory('structure_history')->isValid() => ['warning' => I18n::rawMsg('csrf_token_invalid')],
        !$canRestore => ['warning' => I18n::rawMsg('no_rights_to_this_function')],
        !ArticleSliceHistory::restoreSnapshot(
            Request::post('history_date', 'string'),
            $articleId,
            $languageId,
            ArticleRevision::WORK === Request::post('history_revision', 'int') ? ArticleRevision::WORK : ArticleRevision::LIVE,
        ) => ['warning' => I18n::rawMsg('structure_history_snapshot_not_found')],
        // with the work version the restored version is published like any other change
        default => ['info' => I18n::rawMsg($workVersion ? 'structure_history_snapshot_reactivated_work' : 'structure_history_snapshot_reactivated')],
    };
    Response::sendRedirect(Url::backendPage('content/edit', [
        'article_id' => $articleId,
        'category_id' => $categoryId,
        'language' => $languageId,
        ...$message,
    ]));
}

$previewUrl = Url::article($articleId, $languageId);
// on another domain the frontend lacks the backend session: a key valid for 10 minutes logs the previews in
if (str_starts_with($previewUrl, 'http')) {
    $validTime = new DateTimeImmutable('+10 minutes')->format('YmdHis');
    $previewUrl = Url::article($articleId, $languageId, [
        'rex_history_login' => $user->login,
        'rex_history_session' => HistoryLogin::createSessionKey($user->login, $validTime),
        'rex_history_validtime' => $validTime,
    ]);
}

echo new ArticleHistory(
    previewUrl: $previewUrl,
    snapshots: ArticleSliceHistory::getSnapshots($articleId, $languageId, $workVersion),
    workVersion: $workVersion,
    restoreUrl: $canRestore ? Url::currentBackendPage(['article_id' => $articleId, 'language' => $languageId]) : null,
)->render();
