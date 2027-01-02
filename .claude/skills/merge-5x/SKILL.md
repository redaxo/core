---
name: merge-5x
description: Merge the 5.x branch up into 6.x, from resolving the conflicts to the green CI run on origin/temp. Use when the user asks to merge 5.x into 6.x ("merge 5.x", "5.x hochmergen"), or to continue such a merge.
---

# Merge 5.x into 6.x

`.tools/bin/merge-5x` does the mechanical part, you do the part that needs judgement. Goal: every change of `5.x` either
works in `6.x` the way `6.x` would have written it, or is deliberately left out and mentioned in the summary.

Rules for the pushes:

- Force-pushing to `origin/temp` is allowed at any time, whatever the branch currently contains.
- **Never push to `origin/6.x` without explicit approval** for exactly the commits you have presented. Approval of an
  earlier state, or for an earlier merge, doesn't count.

## 1. Start

Needs a clean working tree. Works on the local branch `merge-5x`, the local `6.x` stays untouched.

```bash
.tools/bin/merge-5x start
```

Git can't follow the restructuring by file similarity, so the script translates the change of `5.x` first (paths and
class names, by the class map in `rector.php`) and applies it as a 3-way merge. It keeps the `6.x` state of screenshots
and baselines, merges the language files by key, updates the actions in all workflows including the `6.x`-only ones, and
prints a report. Work through **all** sections of the report.

If a file is missing in the mapping or a decision is always the same, extend the constants at the top of the script
(own commit, see below) instead of handling it by hand in every merge.

## 2. Resolve

Look at the commits first (`git show <hash>`, if unclear the PR): resolve by the intent of the change, not by its text.

- **Work in groups** (CI and tooling, database, security, content, …): read, resolve and stage one group before reading the
  next, instead of loading all conflicts at once.
- **Conflicts**: The markers contain the base version (zdiff3): the difference between base and `5.x` is what has to be
  carried over into the `6.x` version. Don't take whole files with `--ours`/`--theirs` unless one side really wins
  completely.
- **Applied without conflict**: read the diff of every one of these files. Typical remains: getters that are properties
  in `6.x`, renamed methods and parameters, exception classes, missing `use` imports, untyped constants, Bootstrap
  markup, inline event handlers and `style` attributes (blocked by the CSP).
- **Not applied**: look at the diff of each file and find out whether the changed behavior exists elsewhere in `6.x`
  (the `similar` hint may be wrong). Port it there, or leave it out if `6.x` doesn't have the feature. SCSS changes go to
  `assets/css/src/`, dependency changes of the addons to the root `composer.json`.
- **Code that only exists in `6.x`**: for a bug fix or a changed pattern, search `6.x` for further places with the same
  problem.
- **New classes and tests** go to their final place with their final name, namespace and `6.x` style right in the merge
  commit. The name suggested by the script is mechanical, check it against the neighbouring classes. New classes get
  `@internal` unless they are meant to be public. Add the class to the map in `rector.php`, otherwise neither the addon
  upgrade nor the next merge knows it (not needed if it is internal and unused by addons, but then later changes show up
  as "not applied").
- **Schema changes** of `5.x` belong into `setup/install.php`. Data updates in `update.php` of `5.x` are left out as long
  as 6.0 isn't released, don't create migrations for them (see "Backwards Compatibility" in AGENTS.md). After the
  release, a migration is needed if the merged change also affects existing `6.x` instances. Mention in the summary what
  has been left out.
- **Language keys**: add new ones in `de_de` and `en_gb` next to their neighbours, only if `6.x` uses them. Remove keys
  only if nothing in `6.x` uses them anymore.
- **Actions used in 6.x only** are not updated by dependabot: check the latest release
  (`gh api repos/<owner>/<repo>/releases/latest`) and update hash and version comment.
- **Screenshots and baselines**: never resolve by hand. CI regenerates the screenshots, for the baselines see step 4.

Stage resolved files by name, not with `git add -A`. Don't use `git reset` during the merge, it drops the second parent.

## 3. What goes where

| Change | Place |
|---|---|
| Everything needed so that the `5.x` changes work in `6.x` in its style, including moved/renamed new classes and tests | Merge commit |
| Updates of the merge script, same fix in `6.x`-only code, cleanup noticed on the way, larger adaptation that would hide the merge in the diff | Own commit after the merge commit (conventional commit message, keep them few) |
| New design decisions, larger new UI or API for `6.x`, anything that needs a discussion | Not part of the merge: own PR later, describe it in the summary |

The merge commit has to work on its own. If a feature can't be adapted with reasonable effort, leave it out completely
instead of half, and name it in the summary.

## 4. Check and commit

The fixers change files, so run them first, and everything else in parallel afterwards:

```bash
npm install && npm run build
composer cs
```

```bash
composer phpstan
composer psalm
composer phpunit
npm run lint
```

If `setup/install.php` has changed, run `php project/bin/console migrate` before phpunit.

New findings of phpstan and psalm are treated by their origin. Check first what `5.x` did on purpose:
`git diff $(git merge-base origin/6.x origin/5.x) origin/5.x -- .tools/phpstan .tools/psalm phpstan.dist.neon psalm.xml`

- **Caused by the adaptation** (conflict resolution, translated or ported code): fix it, it often points to a mistake in
  the merge.
- **Accepted in `5.x` too** (the merged code has the same finding in the `5.x` baseline): add it to the baseline.
- **Caused by stricter analysis** (raised level, new rule, tool update coming from `5.x`), in code the merge doesn't
  change otherwise, including `6.x`-only code: add it to the baseline. Fixing it doesn't belong to the merge. If a
  finding looks like a real bug, mention it in the summary.

Fix the first group before running `composer baseline`, which accepts everything that is left. Check afterwards in the
diff that each added entry belongs to one of the other two groups. The baseline changes are part of the merge commit.

Then stage the changes and create the merge commit:

```bash
.tools/bin/merge-5x commit
```

It refuses if conflicts or remains of `5.x` are left. Review the result once more as a whole with
`git diff HEAD^1 HEAD -- ':!.tools/visual-tests/screenshots' ':!assets/js/backend.js' ':!assets/css/backend.css'`.

## 5. CI

```bash
.tools/bin/merge-5x ci     # in the background, takes a few minutes
```

It pushes to `origin/temp`, waits for all workflows and lists the commits they have added. Then:

- **Screenshots**: look at every changed screenshot, before and after (`git show HEAD:<path>` and
  `git show origin/temp:<path>`, written to temporary files; for many similar ones a representative selection in light
  and dark, say so in the summary). Each change has to be explained by a change of the merge. Otherwise find the cause
  instead of accepting it. New screenshots are checked for a correct `6.x` look.
- **Baselines**: accept removed entries. Treat added entries and new findings as in step 4.
- **Code style, assets**: accept.
- **Failures**: `gh run view <id> --log-failed`. Fix the cause. Rerun a job only if the failure is obviously unrelated
  (network, runner).

Take over accepted commits with `.tools/bin/merge-5x amend` (into the last commit; with follow-up commits move them into
the commit they belong to) and amend own fixes too. Repeat `ci` until everything is green without added commits. Stop and
ask if the same failure remains after three attempts.

## 6. Summary and approval

Reply in the language of the user:

- Commits of `5.x` included, and the commits that result from it with hash
- Conflicts and how they were solved: group the trivial ones, explain the ones with a decision
- Adapted without a conflict: files that merged cleanly but needed changes
- Left out, with reason, and suggested follow-up PRs
- New classes with their `6.x` name and place, updated actions
- Accepted screenshot changes with reason
- Added baseline entries: number per identifier, origin, and whether cleaning them up is worth a follow-up PR
- Uncertain decisions, which the user should look at

Link the commits on `temp`, mention that the state is checked out locally on `merge-5x`, and ask for the approval to push.

## 7. Push

After the approval, if `HEAD` is still the commit that was green:

```bash
git push origin HEAD:6.x
git checkout 6.x && git pull --ff-only && git branch -D merge-5x
```

If the push is rejected because `6.x` has moved: `.tools/bin/merge-5x update` repeats the finished merge on the new
state. Then `commit`, cherry-pick the follow-up commits and go back to step 5. A new approval is only needed if something had to be
resolved or changed again. Never force-push to `6.x`.
