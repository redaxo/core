<?php

namespace Redaxo\Core\Backend;

use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Core;
use Redaxo\Core\Database\DatabaseUtil;
use Redaxo\Core\Env;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Http\Context;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Mailer\MailArchive;
use Redaxo\Core\Security\ContentSecurityPolicy;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Util\Markdown\Markdown;
use Redaxo\Core\Util\Timer;
use Redaxo\Core\Util\Type;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Fragment;
use Redaxo\Core\View\Html;

use function count;
use function ini_get;
use function is_array;
use function sprintf;

use const DIRECTORY_SEPARATOR;
use const EXTR_SKIP;

final class Controller
{
    /** Page shown when neither the request nor the user defines a start page. */
    public static string $startPage = 'structure';

    private static bool $inSideNavigation = false;
    private static ?string $page = null;

    /** @var list<string> */
    private static array $pageParts = [];

    private static ?Page $pageObject = null;

    /** @var array<string, Page> */
    private static array $pages = [];

    private function __construct() {}

    public static function setCurrentPage(string $page): void
    {
        self::$page = trim($page, '/ ');
        self::$pageParts = explode('/', self::$page);
        self::$pageObject = null;
    }

    public static function getCurrentPage(): string
    {
        if (null === self::$page) {
            throw new LogicException('Calling getCurrentPage before the backend page has been set is not allowed.');
        }

        return self::$page;
    }

    /**
     * @template T of positive-int|null
     * @param T $part Part index, beginning with 1. If $part is null, an array of all current parts will be returned
     * @param string|null $default Default value
     * @return (T is null ? list<string> : string|null)
     */
    public static function getCurrentPagePart(?int $part = null, ?string $default = null): string|array|null
    {
        if (null === $part) {
            return self::$pageParts;
        }
        --$part;
        return self::$pageParts[$part] ?? $default;
    }

    public static function getCurrentPageObject(): ?Page
    {
        if (!self::$pageObject) {
            self::$pageObject = self::getPageObject(self::getCurrentPage());
        }
        return self::$pageObject;
    }

    public static function requireCurrentPageObject(): Page
    {
        return Type::notNull(self::getCurrentPageObject());
    }

    /** @param string|list<string> $page */
    public static function getPageObject(string|array $page): ?Page
    {
        if (!is_array($page)) {
            $page = explode('/', $page);
        }
        if (!isset($page[0]) || !isset(self::$pages[$page[0]])) {
            return null;
        }
        $obj = self::$pages[$page[0]];
        for ($i = 1, $count = count($page); $i < $count; ++$i) {
            if ($new = $obj->getSubpage($page[$i])) {
                $obj = $new;
            } else {
                return null;
            }
        }
        return $obj;
    }

    /** @return array<string, Page> */
    public static function getPages(): array
    {
        return self::$pages;
    }

    /** @param array<string, Page> $pages */
    public static function setPages(array $pages): void
    {
        self::$pages = $pages;
    }

    public static function getPageTitle(): string
    {
        $parts = [];

        $activePageObj = self::requireCurrentPageObject();
        if ($activePageObj->getTitle()) {
            $parts[] = $activePageObj->getTitle();
        }
        $parts[] = Core::getProject()->instanceName;
        $parts[] = 'REDAXO CMS';

        return implode(' · ', $parts);
    }

    public static function getLoginPage(): Page
    {
        $page = new Page('login', 'Login');
        $page->setPath(Path::core('pages/login.php'));
        $page->setHasNavigation(false);
        return $page;
    }

    public static function appendLoggedInPages(): void
    {
        self::$pages['profile'] = new Page('profile', I18n::msg('profile'))
            ->setPath(Path::core('pages/profile/index.php'));

        self::$pages['credits'] = new Page('credits', I18n::msg('credits'))
            ->setPath(Path::core('pages/credits.php'));

        $logsPage = new Page('log', I18n::msg('logfiles'))->setSubPath(Path::core('pages/system/log.php'));
        $logsPage->addSubpage(new Page('redaxo', I18n::msg('syslog_redaxo'))->setSubPath(Path::core('pages/system/log.redaxo.php')));
        if ('' != ini_get('error_log') && @is_readable(ini_get('error_log'))) {
            $logsPage->addSubpage(new Page('php', I18n::msg('syslog_phperrors'))->setSubPath(Path::core('pages/system/log.external.php')));
        }
        $logsPage->addSubpage(new Page('mailer', I18n::msg('mailer_log'))->setSubPath(Path::core('pages/system/log.mailer.php')));
        if (Env::getBool('REX_MAILER_ARCHIVE') || is_dir(MailArchive::folder())) {
            $logsPage->addSubpage(new Page('mailer_archive', I18n::msg('mailer_archive'))->setSubPath(Path::core('pages/system/log.mailer_archive.php')));
        }

        if ('system' === self::getCurrentPagePart(1) && 'log' === self::getCurrentPagePart(2)) {
            $slowQueryLogPath = DatabaseUtil::slowQueryLogPath();
            if (null !== $slowQueryLogPath && @is_readable($slowQueryLogPath)) {
                $logsPage->addSubpage(new Page('slow_queries', I18n::msg('syslog_slowqueries'))->setSubPath(Path::core('pages/system/log.slow_queries.php')));
            }
        }

        $logsPage->addSubpage(new Page('cronjob', I18n::msg('cronjob_title'))->setSubPath(Path::core('pages/system/log.cronjob.php')));

        self::$pages['structure'] = new MainPage('system', 'structure', I18n::msg('structure'))
            ->setPath(Path::core('pages/structure/index.php'))
            ->setRequiredPermissions('structure/hasStructurePerm')
            ->setPrio(10)
            ->setIcon('rex-icon rex-icon-open-category')
        ;
        self::$pages['content'] = new MainPage('system', 'content', I18n::msg('content'))
            ->setPath(Path::core('pages/structure/content.php'))
            ->setRequiredPermissions('structure/hasStructurePerm')
            ->setHidden()
            ->addSubpage(new Page('edit', I18n::msg('edit_mode'))
                ->setSubPath(Path::core('pages/structure/content.edit.php'))
                ->setIcon('rex-icon rex-icon-editmode')
                ->setItemAttr('left', 'true'),
            )
            ->addSubpage(new Page('functions', I18n::msg('metafuncs'))
                ->setSubPath(Path::core('pages/structure/content.functions.php'))
                ->setIcon('rex-icon rex-icon-metafuncs'),
            )
        ;
        self::$pages['linkmap'] = new MainPage('system', 'linkmap', I18n::msg('linkmap'))
            ->setPath(Path::core('pages/structure/linkmap.php'))
            ->setRequiredPermissions('structure/hasStructurePerm')
            ->setPopup(true)
            ->setHidden()
        ;

        self::$pages['system'] = new MainPage('system', 'system', I18n::msg('system'))
            ->setPath(Path::core('pages/system/index.php'))
            ->setRequiredPermissions('isAdmin')
            ->setPrio(100)
            ->setIcon('rex-icon rex-icon-system')
            ->addSubpage(new Page('settings', I18n::msg('main_preferences'))->setSubPath(Path::core('pages/system/settings.php')))
            ->addSubpage(new Page('lang', I18n::msg('languages'))->setSubPath(Path::core('pages/system/languages.php')))
            ->addSubpage($logsPage)
            ->addSubpage(
                new Page('report', I18n::msg('system_report'))
                ->addSubpage(new Page('html', I18n::msg('system_report'))->setSubPath(Path::core('pages/system/report.html.php')))
                ->addSubpage(new Page('markdown', I18n::msg('system_report_markdown'))->setSubPath(Path::core('pages/system/report.markdown.php'))),
            )
            // settings and overviews of the addons for admins, see SettingsPage
            ->addSubpage(new Page('addons', I18n::msg('system_addons'))
                ->setSubPath(Path::core('pages/system/addons.php'))
                ->setSideNavigation(),
            )
            ->addSubpage(new Page('phpinfo', 'phpinfo')
                ->setHidden(true)
                ->setHasLayout(false)
                ->setPath(Path::core('pages/system/phpinfo.php')),
            )
        ;

        if (Core::getConfig('article_history', false)) {
            self::$pages['content']->addSubpage(new Page('history', '')
                ->setRequiredPermissions('history[article_rollback]')
                ->setSubPath(Path::core('pages/structure/content.history.php'))
                ->setIcon('rex-icon rex-icon-history')
                ->setPopup(true)
                ->setItemAttr('left', 'true')
                ->setLinkAttr('title', I18n::msg('structure_history'))
                ->setLinkAttr('aria-label', I18n::msg('structure_history')),
            );
            self::$pages['system']->addSubpage(new Page('history', I18n::msg('structure_history'))->setSubPath(Path::core('pages/system/history.php')));
        }

        self::$pages['users'] = new MainPage('system', 'users', I18n::msg('users'))
            ->setPath(Path::core('pages/user/index.php'))
            ->setRequiredPermissions('users[]')
            ->setPrio(50)
            ->setIcon('rex-icon rex-icon-user')
            ->addSubpage(
                new Page('users', I18n::msg('users'))
                    ->setSubPath(Path::core('pages/user/users.php')),
            )
            ->addSubpage(
                new Page('roles', I18n::msg('roles'))
                    ->setSubPath(Path::core('pages/user/roles.php'))
                    ->setRequiredPermissions('isAdmin'),
            )
        ;

        self::$pages['mediapool'] = new MainPage('system', 'mediapool', I18n::msg('mediapool'))
            ->setPath(Path::core('pages/mediapool/index.php'))
            ->setRequiredPermissions('media/hasMediaPerm')
            ->setPrio(20)
            ->setIcon('rex-icon rex-icon-media')
            ->setPopup(true)
            ->addSubpage(new Page('media', I18n::msg('pool_file_list'))->setSubPath(Path::core('pages/mediapool/media.php')))
            ->addSubpage(new Page('upload', I18n::msg('pool_file_insert'))->setSubPath(Path::core('pages/mediapool/upload.php')))
            ->addSubpage(new Page('structure', I18n::msg('pool_cat_list'))->setRequiredPermissions('media/hasAll')->setSubPath(Path::core('pages/mediapool/structure.php')))
        ;
    }

    public static function appendPackagePages(): void
    {
        foreach (Addon::getAll() as $addon) {
            foreach ($addon->getPages() as $page) {
                if ($page instanceof SettingsPage) {
                    self::registerSettingsPage($page, $addon);
                } else {
                    self::registerAddonPage($page, $addon);
                }
            }
        }
    }

    /**
     * Registers a top-level addon page and applies the path convention to it and its subpages.
     *
     * A page without an explicit path falls back to `pages/<key>.php`, or `pages/index.php` for the main page
     * whose key equals the addon name.
     */
    private static function registerAddonPage(Page $page, Addon $addon): void
    {
        $prefix = $page->getKey() === $addon->name ? '' : $page->getKey() . '.';

        if (!$page->hasPath()) {
            $page->setPath($addon->getPath('pages/' . ($prefix ?: 'index.') . 'php'));
        }
        self::$pages[$page->getKey()] = $page;

        self::pageSetSubPaths($page, $addon, $prefix);
    }

    /** Registers an addon page in the addon settings of the system page, with the same path convention. */
    private static function registerSettingsPage(SettingsPage $page, Addon $addon): void
    {
        $settings = self::getPageObject('system/addons');
        if (null === $settings) {
            return;
        }

        $prefix = $page->getKey() === $addon->name ? '' : $page->getKey() . '.';
        if (!$page->hasSubPath() && !$page->getSubpages()) {
            $page->setSubPath($addon->getPath('pages/' . ($prefix ?: 'index.') . 'php'));
        }
        $settings->addSubpage($page);

        self::pageSetSubPaths($page, $addon, $prefix);
    }

    private static function pageSetSubPaths(Page $page, Addon $package, string $prefix = ''): void
    {
        foreach ($page->getSubpages() as $subpage) {
            if (!$subpage->hasSubPath()) {
                $subpage->setSubPath($package->getPath('pages/' . $prefix . $subpage->getKey() . '.php'));
            }
            self::pageSetSubPaths($subpage, $package, $prefix . $subpage->getKey() . '.');
        }
    }

    public static function checkPagePermissions(User $user): void
    {
        $check = static function (Page $page) use (&$check, $user): bool {
            if (!$page->checkPermission($user)) {
                return false;
            }

            $subpages = $page->getSubpages();
            foreach ($subpages as $key => $subpage) {
                if (!$check($subpage)) {
                    unset($subpages[$key]);
                }
            }
            $page->setSubpages($subpages);

            return true;
        };

        foreach (self::$pages as $key => $page) {
            if (!$check($page)) {
                unset(self::$pages[$key]);
            }
        }

        // the addon settings only show up when an addon has added a page the user may see
        $system = self::$pages['system'] ?? null;
        if ($system && [] === ($system->getSubpage('addons')?->getSubpages() ?? [])) {
            $system->setSubpages(array_filter($system->getSubpages(), static fn (Page $page): bool => 'addons' !== $page->getKey()));
        }
        self::$pageObject = null;

        $page = self::getCurrentPageObject();
        // --- page pruefen und benoetigte rechte checken
        if (!$page) {
            // --- fallback zur user startpage -> rechte checken
            $page = $user->startPage;
            $page = $page ? self::getPageObject($page) : null;
            if (!$page) {
                // --- fallback zur system startpage -> rechte checken
                $page = self::getPageObject(self::$startPage);
                if (!$page) {
                    // --- fallback zur profile page
                    $page = Type::notNull(self::getPageObject('profile'));
                }
            }
            Response::setStatus(Response::HTTP_NOT_FOUND);
            Response::sendRedirect($page->getHref());
        }
        if ($page !== $leaf = $page->getFirstSubpagesLeaf()) {
            Response::setStatus(Response::HTTP_MOVED_PERMANENTLY);
            $url = $leaf->hasHref() ? $leaf->getHref() : Context::fromGet()->getUrl(['page' => $leaf->getFullKey()]);
            Response::sendRedirect($url);
        }
    }

    /** Includes the current page. A page may be provided by the core or an addon. */
    public static function includeCurrentPage(): void
    {
        $currentPage = self::requireCurrentPageObject();

        Timer::measure('Layout: top.php', function () {
            require Path::core('pages/layout/top.php');
        });

        self::includePath(Type::string($currentPage->getPath()));

        Timer::measure('Layout: bottom.php', function () {
            require Path::core('pages/layout/bottom.php');
        });
    }

    /**
     * Includes the sub-path of current page.
     *
     * @param array<literal-string, mixed> $context
     */
    public static function includeCurrentPageSubPath(array $context = []): mixed
    {
        $page = self::requireCurrentPageObject();

        // a parent with a side navigation renders the navigation and includes the subpage itself
        if (!self::$inSideNavigation) {
            for ($parent = $page->getParent(); null !== $parent; $parent = $parent->getParent()) {
                $parentPath = $parent->getSubPath();
                if ($parent->hasSideNavigation() && null !== $parentPath) {
                    self::$inSideNavigation = true;
                    try {
                        return self::includePath($parentPath, $context);
                    } finally {
                        self::$inSideNavigation = false;
                    }
                }
            }
        }

        $path = $page->getSubPath();
        if (null === $path) {
            throw new LogicException(sprintf(
                $page instanceof MainPage
                    ? 'Current page "%s" is a main page and therefore has no sub-path.'
                    : 'Current page "%s" does not have a sub-path.',
                $page->getFullKey(),
            ));
        }

        if ('.md' !== strtolower(substr($path, -3))) {
            return self::includePath($path, $context);
        }

        $languagePath = substr($path, 0, -3) . '.' . I18n::getLanguage() . '.md';
        if (is_readable($languagePath)) {
            $path = $languagePath;
        }

        [$toc, $content] = Markdown::factory()->parseWithToc(File::require($path), softLineBreaks: false, highlightPhp: true);
        // docs of addons often show images of their repository, e.g. screenshots or badges
        ContentSecurityPolicy::backend()->add('img-src', 'https:');
        $fragment = new Fragment();
        $fragment->setVar('content', $content, false);
        $fragment->setVar('toc', $toc, false);
        $content = $fragment->parse('core/page/docs.php');

        echo new Section(Html::raw($page->getTitle()), Html::raw($content))->render();

        return null;
    }

    /**
     * Includes a path in correct package context.
     *
     * @param array<literal-string, mixed> $context
     */
    private static function includePath(string $path, array $context = []): mixed
    {
        return Timer::measure('Page: ' . Path::relative($path), function () use ($path, $context) {
            foreach (Addon::getAll() as $addon) {
                if (str_starts_with($path, $addon->path . DIRECTORY_SEPARATOR)) {
                    return $addon->includeFile($path, $context);
                }
            }

            $__context = $context;
            $__path = $path;

            unset($context, $path, $addon);

            /** @psalm-suppress TaintedExtract */ // the keys are set by the calling code
            extract($__context, EXTR_SKIP);

            return include $__path;
        });
    }
}
