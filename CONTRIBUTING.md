# Contributing

## Development

The theme is checked with PHP_CodeSniffer, using the WordPress and PHPCompatibilityWP rulesets in `phpcs.xml`. `composer.lock` locks the tools, so every machine runs the same versions.

The repository commits a production-only `vendor/`, because the theme ships with it. The lint tools are development dependencies, so installing them changes tracked files under `vendor/`. Never commit those changes.

### Lint

```sh
composer install
composer run lint
git checkout -- vendor && git clean -fd vendor
```

The last command puts the committed `vendor/` back. `composer run fix` applies the fixes that PHP_CodeSniffer can make on its own. Use `composer install`, never `composer update`, for day-to-day work, so the locked tools stay in place.

The lock needs the `gd` and `mbstring` PHP extensions.

`.aagh/pre-commit` runs PHP_CodeSniffer on the staged PHP files outside `vendor/` and names the files `composer run fix` should be run on.

### Index guards

Every shipped folder, `vendor/` included, carries an `index.php` guard so a web server never lists its contents. Add any missing guards with:

```sh
composer install
composer run index.php
git ls-tree -d -r --name-only "$(git write-tree)" vendor | sed 's|$|/index.php|' | xargs git add --
git checkout -- vendor && git clean -fd vendor
```

Run it after adding a folder, and after any update that changes a package in `vendor/`, once the updated `vendor/` is staged. Composer replaces a package's whole folder when it reinstalls it, which drops the guards inside. The `git ls-tree` line stages the guards only in the `vendor/` folders the index already holds. The last command then removes the guards added to the development tools.

### Continuous integration

The `Checks` workflow (`.github/workflows/checks.yml`) runs on every pull request to `main`, on every push to `main`, and on demand. It has one job per PHP version, 7.4 and 8.6. Each job runs `composer install` from the lock, then `composer run lint`. The install adds the development tools over `vendor/` on the runner only; the workflow never commits or pushes anything.

The lint result comes from `phpcs.xml`, not from the PHP that runs it: PHPCompatibility checks the `testVersion` there (`7.4-`). The newest PHP is there to catch the tools themselves breaking on a new release.

The jobs set PHP up with `shivammathur/setup-php`, which uses the development `php.ini` with `memory_limit=-1` and the latest Composer 2 release. Every action is pinned to a full commit SHA, with the release in a comment.

To read a result, open the pull request's checks, or the run under the repository's Actions tab. Each job is listed as `Checks / PHP <version>`, and each step is labelled `Run <command>`, so a failed step is the command to rerun locally on that PHP version. From a terminal:

```sh
gh run list --workflow checks.yml --branch <branch>
gh run view <run-id> --log-failed
```

To rerun, use Re-run jobs on the run page, or `gh run rerun <run-id> --failed`. To run the workflow on a branch without a pull request, use Run workflow on the workflow's Actions page, or `gh workflow run checks.yml --ref <branch>`.

## Releases

A release is the archive GitHub builds for the tag, which `update-data.json` links to. What the archive leaves out is set by `export-ignore` in `.gitattributes`. Add every new tooling-only file or folder there, so it never reaches a site.
