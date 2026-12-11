<?php

use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ArticleSliceHistory;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Content\ExtensionPoint\ArticleSlicesCopying;
use Redaxo\Core\Content\ExtensionPoint\SliceAdding;
use Redaxo\Core\Content\ExtensionPoint\SliceDeleting;
use Redaxo\Core\Content\ExtensionPoint\SliceMoving;
use Redaxo\Core\Content\ExtensionPoint\SliceUpdating;
use Redaxo\Core\Content\ModulePermission;
use Redaxo\Core\Content\StructurePermission;
use Redaxo\Core\Core;
use Redaxo\Core\ErrorHandler;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\Filesystem\DefaultPathProvider;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Http\Session;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Language\LanguagePermission;
use Redaxo\Core\MediaPool\MediaPoolPermission;
use Redaxo\Core\Security\ComplexPermission;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Type;
use Redaxo\Core\Util\VarDumper;
use Redaxo\Core\View\Fragment;
use Symfony\Component\HttpFoundation\Request as BaseRequest;

// start output buffering as early as possible, so we can be sure
// we can set http header whenever we want/need to
ob_start();
ob_implicit_flush(false);

if ('cli' !== PHP_SAPI) {
    // deactivate session cache limiter
    @session_cache_limiter('');
}

ini_set('session.use_strict_mode', '1');

ini_set('arg_separator.output', '&');
// disable html_errors to avoid html in exceptions and log files
if (ini_get('html_errors')) {
    ini_set('html_errors', '0');
}

// must be called after autoloader to support symfony/polyfill-mbstring
mb_internal_encoding('UTF-8');

// A configured `date.timezone` is overridden deliberately: the timezone belongs to the project, so that it shows
// the same times on every server. Projects with another timezone call `date_default_timezone_set` themselves.
date_default_timezone_set('Europe/Berlin');

Path::init(new DefaultPathProvider(Core::getProject(), true));
Url::init(new DefaultPathProvider(Core::getProject(), false));

// add core lang directory to I18n
I18n::addDirectory(Path::core('lang'));
// add core base-fragmentpath to fragmentloader
Fragment::addDirectory(Path::core('fragments/'));

ErrorHandler::register();

// Derive APP_ENV from REX_MODE for third-party code keying off Symfony's conventional env var
// (dev => "dev", live/hardened => "prod"); APP_DEBUG is derived from REX_MODE by the runtime already.
// A pre-defined APP_ENV is overridden deliberately: REX_MODE is the single source of truth, and a stray
// APP_ENV (hosting panel default, copied Symfony .env) must not leak a different environment.
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = Core::isDevMode() ? 'dev' : 'prod';

Core::getProject()->configure();

// on the console the locale is always english
if ('cli' !== PHP_SAPI) {
    I18n::$defaultLocale = Type::string(Core::getConfig('lang', I18n::$defaultLocale));
}

if ('cli' !== PHP_SAPI) {
    $request = BaseRequest::createFromGlobals();
    // the session is only created when it is actually used, see Session::start()
    $request->setSessionFactory(Session::get(...));
    Core::setRequest($request);
}

VarDumper::register();

// ----------------- REX PERMS

ComplexPermission::register('language', LanguagePermission::class);
ComplexPermission::register('structure', StructurePermission::class);
ComplexPermission::register('modules', ModulePermission::class);
ComplexPermission::register('media', MediaPoolPermission::class);

// ----- SET CURRENT LANGUAGE
// Only when one is requested explicitly. Without a parameter the current language resolves lazily on first
// access (see Language::getCurrentId()), so a run that never asks for one - the console, or a request against
// a database whose language table is not in shape yet - does not read it at all.
if (null !== ($languageId = Request::request('language', 'int', null))) {
    if (Core::isBackend() || Language::exists($languageId)) {
        Language::setCurrentId($languageId);
    }
}

// ----------------- HTTPS REDIRECT
if ('cli' !== PHP_SAPI) {
    if (Response::$forceHttps && !Request::isHttps()) {
        Response::enforceHttps();
    }

    // Skipped in the dev mode: browsers honour the header for its whole max age, which makes an accidental
    // header on a non-public instance a lasting nuisance.
    if (Response::$useHsts && !Core::isDevMode() && Request::isHttps()) {
        Response::setHeader('Strict-Transport-Security', 'max-age=' . Response::$hstsMaxAge);
    }
}

if (Core::getConfig('article_history', false)) {
    Extension::register(
        [ArticleSlicesCopying::class, SliceAdding::class, SliceUpdating::class, SliceMoving::class, SliceDeleting::class],
        static function (ArticleSlicesCopying|SliceAdding|SliceUpdating|SliceMoving|SliceDeleting $ep): void {
            [$articleId, $languageId, $revision] = $ep instanceof ArticleSlicesCopying || $ep instanceof SliceAdding
                ? [$ep->article->id, $ep->article->languageId, $ep->revision]
                : [$ep->slice->articleId, $ep->slice->languageId, $ep->slice->revision];

            // the history covers the live revision only, a copy of all revisions includes it
            if (0 !== ($revision ?? 0)) {
                return;
            }

            $type = match (true) {
                $ep instanceof ArticleSlicesCopying => 'slices_copy',
                $ep instanceof SliceAdding => 'slice_add',
                $ep instanceof SliceUpdating => 'slice_update',
                $ep instanceof SliceMoving => 'slice_move' . $ep->direction->value,
                $ep instanceof SliceDeleting => 'slice_delete',
            };

            ArticleSliceHistory::makeSnapshot($articleId, $languageId, $type);
        },
    );
}

// also with the work version disabled, so that the list of unpublished changes is right when it is enabled again
Extension::register(ArticleContentUpdated::NAME, static function (ArticleContentUpdated $ep): void {
    ArticleRevision::refresh($ep->article->id, $ep->article->languageId);
}, ExtensionLevel::Early);
