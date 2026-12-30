<?php

namespace Redaxo\Core;

use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Database\Table;
use Redaxo\Core\Exception\ConfigurationException;
use Redaxo\Core\Exception\InvalidArgumentException;
use Redaxo\Core\Exception\LogicException;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Migration\Migration;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Validator\Validator;
use Redaxo\Core\View\Fragment;
use ReflectionObject;
use Symfony\Component\Runtime\RunnerInterface;
use Throwable;

use function dirname;
use function sprintf;

use const DIRECTORY_SEPARATOR;
use const STDERR;

abstract class AbstractProject implements RunnerInterface
{
    /** @var non-empty-string */
    public string $projectPath {
        get {
            if (isset($this->projectPath)) {
                return $this->projectPath;
            }

            $file = new ReflectionObject($this)->getFileName();
            if (!is_file($file)) {
                throw new LogicException(sprintf('Cannot auto-detect project base path for project of class "%s".', $this::class));
            }

            $dir = dirname($file);
            while (!is_file($dir . '/composer.json')) {
                if ($dir === dirname($dir)) {
                    throw new LogicException(sprintf('Cannot auto-detect project base path for project of class "%s".', $this::class));
                }

                $dir = dirname($dir);
            }

            return $this->projectPath = $dir;
        }
    }

    /** @var non-empty-string */
    final public string $corePath {
        // The directory of the core itself (this file lives in core's src/).
        get => dirname(__DIR__);
    }

    /** @var non-empty-string */
    public string $backendDirectory = 'redaxo';

    /**
     * Unique id of this installation, used to namespace sessions and cookies. Defaults to the env var
     * `REX_INSTANCE_ID`, which `composer create-project` generates.
     *
     * @var non-empty-string
     */
    public string $instanceId {
        get => $this->instanceId ?? Env::require('REX_INSTANCE_ID');
    }

    /**
     * Name of this installation, shown in the backend and used e.g. in mail subjects.
     * Defaults to the env var `REX_INSTANCE_NAME`.
     */
    public string $instanceName {
        get => $this->instanceName ?? Env::get('REX_INSTANCE_NAME') ?? 'REDAXO';
    }

    /**
     * Absolute url of the frontend with a trailing slash, e.g. `https://example.org/`.
     *
     * Defaults to the env var `REX_BASE_URL`, the project may assign it in {@see configure()} instead, e.g. to derive
     * it from a variable the hosting platform provides. If neither is set, {@see Url::absoluteBase()} derives the
     * url from the request.
     */
    final public ?string $baseUrl = null {
        get {
            if (null === $this->baseUrl && null !== $url = Env::get('REX_BASE_URL')) {
                try {
                    $this->baseUrl = self::normalizeBaseUrl($url);
                } catch (InvalidArgumentException $exception) {
                    throw new ConfigurationException(sprintf('The env var "REX_BASE_URL" is invalid: %s', $exception->getMessage()), previous: $exception);
                }
            }

            return $this->baseUrl;
        }
        set(?string $value) => null === $value ? null : self::normalizeBaseUrl($value);
    }

    public function __construct(
        public readonly Environment $environment,
    ) {}

    /** Configures the project while the core boots, before any addon is loaded. */
    public function configure(): void {}

    /** Initializes the project at runtime, after the core and all addons have booted. */
    public function boot(): void {}

    /**
     * Hook to set up the schema and data the project itself owns, the counterpart of {@see Addon::install()}.
     *
     * Runs on every `migrate` after the core and all installed addons, so it must be idempotent. Describe the
     * target state of the project's own tables here, e.g. via {@see Table}. Whatever a fresh instance needs
     * belongs here: a fresh setup records all migrations as executed without running them.
     *
     * A {@see Migration} is the alternative for steps that should run exactly once, e.g. an expensive data
     * backfill.
     */
    public function install(): void {}

    /** @return non-empty-string */
    private static function normalizeBaseUrl(string $url): string
    {
        if (!Validator::factory()->url($url)) {
            throw new InvalidArgumentException(sprintf('The base url must be a full url, "%s" given.', $url));
        }

        return rtrim($url, '/') . '/';
    }

    final public function bootCore(): void
    {
        if (Environment::Console === $this->environment) {
            set_time_limit(0);

            // setup a minimal exception handler to print early errors,
            // happening before redaxo itself was able to register its ErrorHandler
            set_exception_handler(static function (Throwable $exception): void {
                fwrite(STDERR, $exception->getMessage() . "\n");
                fwrite(STDERR, $exception->getTraceAsString() . "\n");
                exit(254);
            });
        }

        Core::setProject($this);

        require dirname(__DIR__) . '/boot/core.php';
    }

    final public function bootAddons(): void
    {
        require dirname(__DIR__) . '/boot/addons.php';
    }

    final public function enlist(): void
    {
        $folder = Path::base('/');

        if (is_readable($folder . 'lang')) {
            I18n::addDirectory($folder . 'lang');
        }
        if (is_readable($folder . 'fragments')) {
            Fragment::addDirectory($folder . 'fragments' . DIRECTORY_SEPARATOR);
        }
    }

    #[Override]
    final public function run(): int
    {
        $this->bootCore();

        require dirname(__DIR__) . '/boot/' . $this->environment->value . '.php';

        return 0;
    }
}
