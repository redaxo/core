<?php

namespace Project;

use Override;
use Redaxo\Core\AbstractProject;

final class Project extends AbstractProject
{
    #[Override]
    public function configure(): void
    {
        // Configuration for the project. Runs on every request,
        // while the core boots and before any addon is loaded.

        // Reject backend passwords known from data breaches. This sends the first 5 characters
        // of the SHA-1 hash of new passwords to the external service haveibeenpwned.com.
        // \Redaxo\Core\Security\BackendLogin::$passwordPolicy = new \Redaxo\Core\Security\BackendPasswordPolicy(rejectCompromised: true);

        // Fix settings in code, so they are versioned with the project instead of living in the database.
        // They win over the stored values and are shown read-only in the settings forms. Secrets belong into `.env`.
        // \Redaxo\Core\Config::fix('core', ['article_history' => true]);
    }

    #[Override]
    public function boot(): void
    {
        // Runtime initialization for the project. Runs on every request,
        // after the core and all addons have booted.
    }

    #[Override]
    public function install(): void
    {
        // Describe the tables the project owns here, e.g. via `Table::get(...)->ensureColumn(...)->ensure()`.
        // Runs on every `console migrate`, after the core and all addons, so it has to be idempotent.
        // For steps that should run exactly once there are migrations: `console migrate:make <description>`.
    }
}
