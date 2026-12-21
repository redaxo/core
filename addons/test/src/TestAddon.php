<?php

namespace Redaxo\Test;

use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Backend\ExtensionPoint\BackendPagesPrepared;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\Cronjob\AsCronjob;
use Redaxo\Core\ExtensionPoint\AsExtension;

final class TestAddon extends Addon
{
    /**
     * Adds the README as a markdown page and a page showing all form field types below the system pages, so that
     * their backend rendering stays covered by the visual tests.
     */
    #[AsExtension]
    public function addMarkdownPage(BackendPagesPrepared $ep): void
    {
        // the system page is absent e.g. during setup
        $system = $ep->subject['system'] ?? null;

        $system?->addSubpage(new Page('markdown', 'Markdown')->setSubPath($this->getPath('README.md')));
        $system?->addSubpage(new Page('form', 'Form')->setSubPath($this->getPath('pages/form.php')));
    }

    /** Covers non-static cronjob methods, which are called on the existing addon instance. */
    #[AsCronjob('test_addon', '@hourly')]
    public function cronjob(): string
    {
        return 'Called on addon ' . $this->name;
    }
}
