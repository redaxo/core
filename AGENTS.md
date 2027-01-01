# AGENTS.md

This file provides guidance to AI coding assistants working with code in this repository.

## Project Overview

REDAXO is a PHP Content Management System. This repository (`redaxo/core`) contains the core. PHP 8.5+ is required.

The default development branch is `6.x` — PRs target this branch unless stated otherwise. `5.x` is the maintenance branch.

Bugfixes for code that also exists in `5.x` target `5.x` only — `5.x` is merged up into `6.x` regularly, so no separate
`6.x` PR is needed. PRs against `6.x` are for new features, changes and bugs that only exist in `6.x`.
The merge is described in `.claude/skills/merge-5x/SKILL.md`, new classes of `5.x` get their `6.x` name there.

## Common Commands

### Quality Checks
```bash
composer check          # Run all checks (cs + sa + phpunit)
composer cs              # Code style: rector + php-cs-fixer (fixes in place — no dry-run script)
composer sa              # Static analysis: phpstan + psalm
composer phpunit         # Run all test suites
composer baseline        # Regenerate all analysis baselines
```

### Individual Tools
```bash
composer phpstan        # PHPStan
composer psalm          # Psalm (including taint analysis)
composer psalm:no-cache # Psalm with a cleared cache (see note below)
composer rector         # Rector
composer cs-fixer       # php-cs-fixer
```

> **Stale Psalm cache:** If `composer psalm` reports errors that look unrelated to your changes (or that disappear/reappear
> depending on which files you touched), rerun with `composer psalm:no-cache` before assuming the errors are real or going
> through git-stash gymnastics to compare against the baseline.

### Running a Single Test
```bash
vendor/bin/phpunit --filter testMethodName
vendor/bin/phpunit tests/Database/SqlTest.php
```

### Console & Docker
```bash
php project/bin/console                      # List all CLI commands (Symfony Console)
php project/bin/console setup                # Run setup
php project/bin/console migrate              # Bring the DB in line with the code after a code update
php project/bin/console migrate:status       # List pending migrations (exits non-zero if there are any)
php project/bin/console migrate:cleanup      # Remove the data of addons no longer installed via composer (after a release switch)
php project/bin/console migrate:make <desc>  # Create a migration file (--package=core|project|<addon>)
docker-compose up -d                        # Start (port 80)
REDAXO_PORT=8080 docker-compose up -d       # Start on custom port
```

## Architecture

### What belongs to this repo
This repository **is** the `redaxo/core` package — the package is the whole repository root, not a subdirectory. Everything in the root ships as core except the dev-only paths excluded from the dist via `.gitattributes` `export-ignore` (notably `addons/`, `project/`, `tests/`, `assets/css/src/`, `assets/js/src/`, `package.json`, the dotfiles and the analysis configs). Core's PHP classes (`Redaxo\Core\`) live in `src/`, but core equally comprises the boot sequence (`boot/`), backend pages (`pages/`), fragment templates (`fragments/`), translations (`lang/`), setup (`setup/`), DB schemas (`schemas/`) and the committed `assets/` (compiled CSS plus vendor JS/fonts).

### Backend assets build
The backend uses no frontend framework: the scripts are vanilla ES modules in `assets/js/src/`, bundled by esbuild into `assets/js/backend.js` (`build:backend-js`) together with the npm libraries they import, and the own stylesheet lives in `assets/css/src/` (tokens, cascade layers, native nesting), bundled into `assets/css/backend.css` (`build:backend-css`). The markup uses REDAXO components only (`.rex-button` with `data-variant`, `.rex-input`, `.rex-table` …, utilities `.rex-u-*`), states go through ARIA and data attributes; the styles of the Bootstrap 3 markup and the former utility names live in `assets/css/src/compat/`, built into `bootstrap-compat.css`, which the backend loads only when an addon calls `Asset::requireBootstrapCompat()`. External files (Font Awesome) are pulled in via npm and copied by `build:js` (`.tools/build/copy-vendor-assets.mjs`). All built and copied files are **committed** to `assets/` so that Composer consumers never run npm; rebuild with `npm install && npm run build`, the `Build Assets` workflow does this automatically on PRs. There is no Sass and no runtime compilation — addons restyle the backend with plain CSS, which wins over the core's layers since it is unlayered. The backend supports Chrome/Edge 125, Firefox 128 (ESR) and Safari 18 — the esbuild target — so features newer than that (e.g. `@scope`) are off limits. `npm run lint` checks the styles: stylelint keeps literal colors in `tokens.css` and forbids removing the focus outline, `check:contrast` verifies the contrast of the color tokens and `check:classes` reports classes of the markup that are neither styled nor scripted. The visual tests also run axe on every recorded page (light and dark) and fail on serious and critical violations.

The backend sends a nonce-based Content-Security-Policy (`Redaxo\Core\Security\ContentSecurityPolicy`): scripts and styles come from files or carry `Response::getNonce()`, inline event handlers (`onclick=…`) and `style` attributes are blocked. Use data attributes with a handler in the ES modules and classes instead; a page or addon that needs further sources adds them for the current request via `ContentSecurityPolicy::backend()->add(…)`.

In `package.json` the split is by *what ends up in the product*: `dependencies` are the libraries whose files are copied or compiled into `assets/`, `devDependencies` are tools that only run while building or testing (esbuild, Playwright). As with the composer dev tools, all versions are pinned exactly and `package-lock.json` is not committed; `.tools/bin/update-tools` bumps the `devDependencies`, while the shipped libraries are updated deliberately because they change the built output. All font files live in `assets/fonts/`, one subdirectory per library (`font-awesome/`).

Two addons live under `addons/`, but they are different in nature: **`debug`** is the `redaxo/debug` package — a real, published addon that is split out into a standalone repository via git subtree split and required here only as a dev dependency. **`test`** is an internal helper used solely within this repo for testing and is *not* published.

The **`composer-plugin/`** directory is the `redaxo/composer-plugin` package — likewise published via subtree split and required by core, so every project gets it (only `config.allow-plugins` has to list it). It is the place for Composer-side behavior that would otherwise need configuration in each project's composer.json, which can't be changed by updates: it sets `Redaxo\Core\Runtime` as the default `extra.runtime.class` initializes projects created via `composer create-project` and points out when `console migrate` is due. It runs inside the Composer process, so it must not depend on core classes, and since deployments may run Composer with `--no-plugins`, nothing at runtime may depend on it having run.

The **`project/` skeleton** is the `redaxo/project` package — published standalone via git subtree split and used with `composer create-project` — which also doubles as this repo's local development instance (see *Local dev instance* below). Visual-test fixtures (modules/templates) live under `.tools/fixtures/` (namespace `Redaxo\Core\Fixtures`), so they stay out of the shipped skeleton.

### Key concepts
- **`Core` static class** (`src/Core.php`) — central application registry for paths, config, request, current user.
- **Addon system** — `Addon` / `AddonManager` (`src/Addon/`). Each addon is a subclass of `Addon`, registered via composer.json `extra.redaxo.addon-class`. There is no install/activation state: a composer package of type `redaxo-addon` *is* an installed, active addon, and `console migrate` brings its schema in line. Adding or removing an addon is a composer change, i.e. a commit. Metadata comes from composer.json; integration happens through overridable hooks — `boot()` (runtime init), `install()` (schema/data setup — must be idempotent, runs on every `console migrate`), `getOwnedSchema()` (the tables/columns removed once the addon is removed via composer — recorded by `migrate`, removed by `console migrate:cleanup`, which deployments run after switching to the new release), `getPages()` (backend pages) — plus the `$load` and `$defaultConfig` properties.
- **Schema & migrations** — two complementary mechanisms, both driven by `console migrate`. *Convergent:* core, every addon and the project describe the target state of the tables they own in their `install()` hook (via `Table`/`Column`), which is re-applied on every run and must be idempotent. *Versioned:* steps that should run exactly once — an expensive data backfill, DDL for tables no package owns — live as `Migration` files in a `migrations/` directory of the core, an addon or the project, found by `glob` and tracked in the ledger table `rex_migration` (mechanism in `src/Migration/`). A fresh install/setup *baselines* migrations (records them without running), so everything a fresh instance needs must be in `install()`, not in a migration.  
  Which of the two fits is a case-by-case call. `install()` is often the better place even for renames and cleanups: it is idempotent, works from any starting state, and you control the order within the hook, so rescue-before-destroy can be written as one guarded block (`if ($table->hasColumn(…)) { …; $table->removeColumn(…); }`). A migration buys you the ledger — use it when repeating the check on every deploy is what you want to avoid.
- **Extension points** — REDAXO's hook/event system: register listeners with `Extension::register('NAME', ...)`, fire points with `Extension::dispatch(new ExtensionPoint(...))`. Classes live under `Redaxo\Core\ExtensionPoint`. This is the primary integration mechanism for addons.
- **Fragments** (`fragments/`) — template snippets rendered via `Fragment` (`src/View/Fragment.php`).
- **Boot flow** — `AbstractProject` (Symfony `RuntimeInterface`) drives boot via `boot/core.php` → `boot/addons.php` → environment entry (`boot/backend.php`, `boot/frontend.php`, `boot/console.php`). The entry points live in the project (`project/public/index.php`, `project/public/redaxo/index.php`, `project/bin/console`). The project hooks into boot twice: `configure()` during the core boot (static configuration, before any addon is loaded) and `boot()` after the core and all addons have booted (runtime initialization).
- **Local dev instance** — `project/` is loaded as a Composer path repo and symlinked into `vendor/redaxo/project`. `composer install`/`update` runs `.tools/bin/init-project`, which writes the gitignored `project/vendor/autoload_runtime.php` shim (delegating to the root autoloader). Run the app via `project/bin/console` and the `project/public/` document root; runtime data lives in `project/var/` (gitignored).

### Class naming
All core classes live in the `Redaxo\Core\` namespace, mapped to `src/`. Tests live under `tests/` mirroring the `src/` layout, namespace `Redaxo\Core\Tests`, files named `*Test.php`.

## Coding Standards

- 4 spaces indentation, LF line endings, UTF-8
- Soft line limit ~120 chars (applies to comments too — don't wrap at 80)
- In multi-line phpdoc descriptions (e.g. for `@param`), indent continuation lines by 4 spaces — don't align them with the start of the description text
- Code style enforced by rector + php-cs-fixer (custom REDAXO config) — run `composer cs` after edits
- PHPStan level 7 + Psalm level 1, both with baselines in `.tools/phpstan/` and `.tools/psalm/`
- PHPUnit strict mode: warnings, notices, deprecations all fail the build
- In tests, prefer data providers over repeating similar test methods; name providers with a `provide` prefix and place each one directly after its test method
- In YAML files, prefer single quotes when quoting is needed
- In German UI texts (`de_de.lang`), avoid addressing the user directly (neither "Du" nor "Sie", including imperatives like "Prüfe …"): "Für diese Funktion fehlen die nötigen Rechte." instead of "Sie haben keine Rechte für diese Funktion!" If a neutral wording would be awkward, use "Sie"
- Comments and commit messages in English; commits use conventional commits (`feat:`, `fix:`, `refactor:`, `docs:`, `chore:`, `test:`, `style:`, `ci:`). The same rules (English + conventional commit prefix) apply to PR titles, since they become the commit message on squash merge
- Don't write bare `@name` tokens in commit messages (e.g. annotations like `@internal`/`@deprecated`, or anything that looks like a username): GitHub autolinks them into user mentions and pings a random account. Wrap them in backticks (`` `@internal` ``) — GitHub renders code spans in commit messages and doesn't link mentions inside them
- **Properties**: prefer modern public properties (with `readonly`, asymmetric visibility, property hooks as appropriate) over getter/setter methods
- **Form field attributes** (`#[Text(…)]`, `#[Choice(…)]` …): one line if only the label is given, otherwise one argument per line with a trailing comma; the label stays positional, all other arguments are named. Each attribute gets its own `#[…]`
- Don't put issue references (`Fixes #123`, `Closes #123`) in commit messages — they belong in the PR description instead

### Unexpected values
Fail loudly instead of hiding errors: if a value can't be missing or invalid in practice, assert it (e.g. `Type::string(…)`, `Type::notNull(…)`) or throw an exception. Don't silence static analysis with casts or fallbacks like `?? ''` or `?: []`. This also applies to mistakes in the calling code, e.g. a hard-coded id that doesn't exist.

Use a fallback only if the missing value is a normal case at runtime, e.g. a file that isn't part of the mediapool.

### Comments
The measure for a code comment is whether it helps someone looking at this code in a year — not whether it explains the change being made right now.

- Don't comment the diff ("this used to be X") — that belongs in the commit message or PR description.
- Leave out what the code already says, e.g. restating a method or variable name.
- Keep what stays compact — one precise sentence beats three explanatory ones.

### Baselines
The static analysis baselines exist to grandfather pre-existing issues. **New code must not add to the baselines** — fix the issue instead. Only regenerate baselines (`composer baseline`) when intentionally accepting new findings, and call that out in the PR.

## Merging Pull Requests

Unless told otherwise, "merge the PR" means a squash merge with a message you write yourself (following the commit message rules above):

- Write subject and body from the final diff, not from the commit list or an outdated PR description. Pass both explicitly (`gh pr merge --squash --subject … --body-file …`), otherwise GitHub fills the body with all commit messages and lists every committer as co-author.
- Subject: the PR title including its conventional commit prefix, improved if necessary, with ` (#<number>)` appended (GitHub doesn't add it to a custom subject).
- Body: briefly what was wrong or missing and why it is solved this way. Leave it empty if the subject says it all.
- Decide on co-authors by looking at the individual commits: add a `Co-authored-by: Name <email>` trailer for everyone besides the PR author who contributed substantially (functional additions, restructuring, relevant tests). Merging the base branch, code style fixes, typos, baseline or screenshot updates and similar don't count. No trailers for bots or AI tools.
- People may have committed under several accounts or email addresses: add only one trailer per person, and none for the PR author.
- Mention the final message and the co-author decision in your reply.

## Backwards Compatibility

- `6.x` is actively under development and has not shipped a stable release yet. Breaking changes to public APIs are acceptable while we still can — prefer **fixing the design** over piling on `@deprecated` shims.
- `@internal`-marked symbols may change without notice.
- Mark new classes `@internal` by default. Only omit it when the class is deliberately part of the public API. In that case, review every public property, constant, and method individually and mark `@internal` each one that isn't meant to be a public contract — public visibility alone shouldn't lock you into supporting it.
- DB schema changes belong in the relevant install/update path.
- Don't add migrations to the core until 6.0 is released, neither for updates from `5.x` nor between states of `6.x`:
  `setup/install.php` only describes the target state. How `5.x` projects are ported is still open, for now only the
  rector rules are maintained for it. After the release, changes affecting existing `6.x` instances need a migration.
- Behavior that needs to stay aligned with `5.x` (because changes are regularly merged up) should be kept structurally close to its `5.x` counterpart unless the divergence is intentional.
