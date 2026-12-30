<?php

namespace Redaxo\Core\Util;

use Redaxo\Core\Base\FactoryTrait;
use Redaxo\Core\Env;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Util\ExtensionPoint\EditorUrl;

use function array_key_exists;
use function ini_get;
use function is_string;

use const DIRECTORY_SEPARATOR;

class Editor
{
    use FactoryTrait;

    public const string EDITOR_ATOM = 'atom';
    public const string EDITOR_EMACS = 'emacs';
    public const string EDITOR_IDEA = 'idea';
    public const string EDITOR_MACVIM = 'macvim';
    public const string EDITOR_PHPSTORM = 'phpstorm';
    public const string EDITOR_SUBLIME = 'sublime';
    public const string EDITOR_TEXTMATE = 'textmate';
    public const string EDITOR_VSCODE = 'vscode';
    public const string EDITOR_XDEBUG = 'xdebug';

    // see https://github.com/filp/whoops/blob/master/docs/Open%20Files%20In%20An%20Editor.md
    // keep this list in sync with the array in getSupportedEditors() excluding xdebug
    /** @var array<self::EDITOR_*, string> */
    private array $editors = [
        self::EDITOR_ATOM => 'atom://core/open/file?filename=%f&line=%l',
        self::EDITOR_EMACS => 'emacs://open?url=file://%f&line=%l',
        self::EDITOR_IDEA => 'idea://open?file=%f&line=%l',
        self::EDITOR_MACVIM => 'mvim://open/?url=file://%f&line=%l',
        self::EDITOR_PHPSTORM => 'phpstorm://open?file=%f&line=%l',
        self::EDITOR_SUBLIME => 'subl://open?url=file://%f&line=%l',
        self::EDITOR_TEXTMATE => 'txmt://open?url=file://%f&line=%l',
        self::EDITOR_VSCODE => 'vscode://file/%f:%l',
    ];

    // we expect instantiation via factory()
    final private function __construct() {}

    /** Creates a Editor instance. */
    public static function factory(): static
    {
        $class = static::getFactoryClass();
        return new $class();
    }

    /**
     * @param int|numeric-string $line
     *
     * @return string|null Unescaped url
     *
     * @psalm-taint-escape url_scheme
     */
    public function getUrl(string $filePath, int|string $line): ?string
    {
        $editor = $this->getName();

        $editorUrl = null;

        $editorBasepath = $this->getBasepath();
        if ($editorBasepath) {
            // replace remote base path with local base path
            $filePath = str_replace(Path::base(), $editorBasepath, $filePath);
        }

        if (null === $editor || str_contains($filePath, '://')) {
            // don't provide editor urls for paths containing "://", like "rex://..."
            // but they can be converted into an url by the extension point below
        } elseif (isset($this->editors[$editor]) || 'xdebug' === $editor) {
            if ('xdebug' === $editor) {
                // if xdebug is not enabled, use `get_cfg_var` to get the value directly from php.ini
                $editorUrl = ini_get('xdebug.file_link_format') ?: Type::string(get_cfg_var('xdebug.file_link_format'));
            } else {
                $editorUrl = $this->editors[$editor];
            }

            $editorUrl = str_replace('%l', (string) $line, $editorUrl);
            $editorUrl = str_replace('%f', $filePath, $editorUrl);
        }

        return Extension::dispatch(new EditorUrl($editorUrl, $filePath, (int) $line));
    }

    /** @return array<self::EDITOR_*, string> */
    public function getSupportedEditors(): array
    {
        return [
            self::EDITOR_ATOM => 'Atom',
            self::EDITOR_EMACS => 'Emacs',
            self::EDITOR_IDEA => 'IDEA',
            self::EDITOR_MACVIM => 'MacVim',
            self::EDITOR_PHPSTORM => 'PhpStorm',
            self::EDITOR_SUBLIME => 'Sublime Text',
            self::EDITOR_TEXTMATE => 'Textmate',
            self::EDITOR_VSCODE => 'Visual Studio Code',
            self::EDITOR_XDEBUG => 'Xdebug via xdebug.file_link_format (php.ini)',
        ];
    }

    /**
     * Returns the editor name, e.g. „atom“, from the `editor` cookie or the env var `REX_EDITOR`.
     *
     * @return self::EDITOR_*
     */
    public function getName(): ?string
    {
        $supportedEditors = $this->getSupportedEditors();

        $editor = is_string($_COOKIE['editor'] ?? null) ? $_COOKIE['editor'] : Env::get('REX_EDITOR');

        if (null !== $editor && array_key_exists($editor, $supportedEditors)) {
            return $editor;
        }

        return null;
    }

    /** Returns the local base path from the `editor_basepath` cookie or the env var `REX_EDITOR_BASEPATH`. */
    public function getBasepath(): ?string
    {
        $path = is_string($_COOKIE['editor_basepath'] ?? null) ? $_COOKIE['editor_basepath'] : Env::get('REX_EDITOR_BASEPATH');

        return $path ? rtrim($path, '\\/') . DIRECTORY_SEPARATOR : null;
    }
}
