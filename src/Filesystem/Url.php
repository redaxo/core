<?php

namespace Redaxo\Core\Filesystem;

use Redaxo\Core\AbstractProject;
use Redaxo\Core\Backend\Controller;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ExtensionPoint\ArticleUrl;
use Redaxo\Core\Core;
use Redaxo\Core\Exception\ConfigurationException;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Util\Str;
use Symfony\Component\HttpFoundation\Request;

/**
 * Utility class to generate URLs, relative ones unless stated otherwise.
 *
 * @psalm-import-type TUrlParams from Str
 */
final class Url
{
    private static DefaultPathProvider $pathprovider;

    private function __construct() {}

    /** Initializes the class. */
    public static function init(DefaultPathProvider $pathProvider): void
    {
        self::$pathprovider = $pathProvider;
    }

    /**
     * Returns a base url.
     *
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function base(string $file = ''): string
    {
        return self::$pathprovider->base($file);
    }

    /**
     * Returns an absolute url below the frontend base, see {@see AbstractProject::$baseUrl}.
     *
     * Without a configured base url it is derived from the current request (so it follows the `Host` header then).
     * On the console there is no request, so the base url has to be configured there.
     *
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function absoluteBase(string $file = ''): string
    {
        /** @var non-empty-string|null $url normalized by the property hook */
        $url = Core::getProject()->baseUrl;

        if (null !== $url) {
            return $url . $file;
        }

        if (!Core::hasRequest()) {
            throw new ConfigurationException('The base url is missing, the env var "REX_BASE_URL" is required to build absolute urls on the console.');
        }

        $request = Core::getRequest();

        $path = $request->getBasePath();
        if (Core::isBackend()) {
            $path = substr($path, 0, (int) strrpos($path, '/'));
        }

        return $request->getSchemeAndHttpHost() . $path . '/' . $file;
    }

    /**
     * Returns the url to the frontend.
     *
     * @return non-empty-string
     */
    public static function frontend(string $file = ''): string
    {
        return self::$pathprovider->frontend($file);
    }

    /**
     * Returns the url to the frontend-controller (index.php from frontend).
     *
     * @param TUrlParams $params
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function frontendController(array $params = []): string
    {
        $query = Str::buildQuery($params);
        $query = $query ? '?' . $query : '';
        return self::$pathprovider->frontendController() . $query;
    }

    /**
     * Returns the url to the backend.
     *
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function backend(string $file = ''): string
    {
        return self::$pathprovider->backend($file);
    }

    /**
     * Returns the url to the backend-controller (index.php from backend).
     *
     * @param TUrlParams $params
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function backendController(array $params = []): string
    {
        $query = Str::buildQuery($params);
        $query = $query ? '?' . $query : '';
        return self::$pathprovider->backendController() . $query;
    }

    /**
     * Returns the url to a backend page.
     *
     * @param TUrlParams $params
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function backendPage(string $page, array $params = []): string
    {
        return self::backendController(array_merge(['page' => $page], $params));
    }

    /**
     * Returns the url to the current backend page.
     *
     * @param TUrlParams $params
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function currentBackendPage(array $params = []): string
    {
        return self::backendPage(Controller::getCurrentPage(), $params);
    }

    /**
     * Returns the url to the article.
     *
     * @param TUrlParams $params
     */
    public static function article(?int $id = null, ?int $languageId = null, array $params = []): string
    {
        $languageId = (int) $languageId;

        // ----- get id
        if (!$id) {
            $id = Article::getCurrentId();
        }

        // Wenn eine rexExtension vorhanden ist, immer die Sprache mitgeben!
        // Die rexExtension muss selbst entscheiden was sie damit macht
        if (!Language::exists($languageId) && (Language::count() > 1 || Extension::hasExtensions(ArticleUrl::class))) {
            $languageId = Language::getCurrentId();
        }

        // ----- EXTENSION POINT
        $url = Extension::dispatch(new ArticleUrl($id, $languageId, $params));

        if (null === $url) {
            $languageParam = Language::count() > 1 ? '&language=' . $languageId : '';

            $params = Str::buildQuery($params);
            $params = $params ? '&' . $params : '';

            $url = self::frontendController() . '?article_id=' . $id . $languageParam . $params;
        }

        return $url;
    }

    /**
     * Returns the url to the media-folder.
     *
     * @return non-empty-string
     *
     * @psalm-taint-escape url_scheme
     * @psalm-taint-specialize
     */
    public static function media(string $file = ''): string
    {
        return self::$pathprovider->media($file);
    }

    /**
     * Returns the url to the assets folder.
     *
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function assets(string $file = ''): string
    {
        return self::$pathprovider->assets($file);
    }

    /**
     * Returns the url to the assets folder of the core, which contains all assets required by the core to work properly.
     *
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function coreAssets(string $file = ''): string
    {
        return self::$pathprovider->coreAssets($file);
    }

    /**
     * Returns the url to the assets folder of the given addon, which contains all assets required by the addon to work properly.
     *
     * @param non-empty-string $addon
     * @return non-empty-string
     *
     * @psalm-taint-specialize
     */
    public static function addonAssets(string $addon, string $file = ''): string
    {
        return self::$pathprovider->addonAssets($addon, $file);
    }
}
