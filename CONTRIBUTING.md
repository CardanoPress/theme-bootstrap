# Contributing

## Development

Lint, static analysis and tests must give the same result on every machine, so the development tools, the CardanoPress core copy and the WordPress copy they run against are pinned:

- `composer.lock` locks the development tools (PHPUnit, PHPStan, PHP_CodeSniffer, the WordPress stubs and their extensions) and the CardanoPress core and ISPO releases that Composer installs into `.cache/cardanopress/` and `.cache/cardanopress-ispo/` for PHPStan to scan and the tests to load. It also locks the packages the theme ships in `vendor/`.
- `composer run setup` installs a fixed WordPress release and its test library into `.cache/`, which `phpstan.neon` scans and the tests load. The release matches the minor version of the locked `php-stubs/wordpress-stubs`.

The repository commits a production-only `vendor/`, because the theme ships with it. The development tools are development dependencies, so installing them changes tracked files under `vendor/`. Never commit those changes. Put the committed `vendor/` back once you are done:

```sh
git checkout -- vendor && git clean -fdx vendor
```

`composer.json` keeps `kermage/external-update-manager` in `vendor/kermage/` with an `installer-paths` entry. Without it, `composer/installers`, which the CardanoPress core copy brings in, would install that package into `wp-content/`, because its type is `wordpress-dropin`.

The lock needs the `gd` and `mbstring` PHP extensions, and the tests also need `mysqli`.

### Set up

The tests need a MySQL or MariaDB server. Setup writes its settings into the test library's config:

```sh
composer install
composer run setup -- --db-host=<host> --db-name=<name> --db-user=<user> --db-pass=<pass>
```

Arguments after `--` go to `themeplate setup`. It creates the database unless it exists; pass `--db-creation=false` to skip that, for a database that already exists or when only lint and analyse will run, which do not need a database.

Setup keeps an existing `.cache/` as it is, even when it holds another WordPress version or other database settings. Delete `.cache/` before running setup on a machine that ran it before, or after the pin changes, and run `composer install` again so Composer puts the CardanoPress core and ISPO copies back into `.cache/`.

### Lint, analyse and test

```sh
composer run lint
composer run analyse
composer run test
```

`composer run fix` applies the fixes that PHP_CodeSniffer can make on its own. Use `composer install`, never `composer update`, for day-to-day work, so the locked tools stay in place.

PHPStan reads `phpstan.neon`, which has no baseline: fix a finding in the code. When a finding comes from something PHPStan cannot see, handle it there instead, with a comment that gives the reason. `tests/phpstan-constants.php` defines the theme constants PHPStan cannot read from `functions.php`, `php-stubs/wp-cli-stubs` declares the WP-CLI classes, and `tests/phpstan-navwalker.php` declares the ThemePlate plugin's walker, which `includes/class-clean-navbar.php` extends when that plugin is active. PHPStan skips `includes/class-actions.php`, the theme's stand-in for the ISPO plugin's `Actions` class, and checks the templates against the ISPO copy instead.

`tests/Integration/NavbarTest.php` renders the theme's menus and compares them with the markup in `tests/fixtures/navbar/`. Update a fixture only for a markup change you mean to ship.

`tests/bootstrap.php` loads those CardanoPress core and ISPO copies, with one ISPO pool row per rewards-dates state: no dates, a start only, an end only, both, both on the same epoch, and a start after the end. `tests/Integration/IspoCountdownTest.php` renders the ISPO Countdown page template for each row.

`tests/Integration/CoreTemplatesWithoutCoreTest.php` checks the theme on a site where the core plugin is not running. Its tests run in their own processes, and it sets `CARDANOPRESS_BOOTSTRAP_TESTS_WITHOUT_CORE=1` for them, so `tests/bootstrap.php` loads only the ISPO copy there.

The theme needs PHP 8.2, yet it can stay active on a site below that, after an update that skipped WordPress's PHP check or a PHP downgrade. There `functions.php` loads only `includes/compatibility.php` and stops, so nothing from `vendor/` loads. CardanoPress still loads the theme's template overrides in `cardanopress/` there, so a theme function they call must sit behind a `function_exists()` check. `tests/Integration/CompatibilityTest.php` loads that file over the whole theme, each test in its own process, and checks its admin notice, its plain page template, the HTML5 script support CardanoPress looks for, and its switch to the default theme on activation, made only when that theme is installed. `tests/smoke74.php` checks the stop itself on PHP 7.4, without WordPress or PHPUnit: that `functions.php` returns after loading only `includes/compatibility.php`, the hooks it adds, its WP-CLI warning, that `includes/compatibility-template.php` parses, the HTML5 support it declares, and that every theme function called directly in a file under `cardanopress/` is guarded. Run it on PHP 7.4 with `php tests/smoke74.php`; on PHP 8.2 or higher it skips. PHPStan skips the script, which stubs the WordPress functions it needs.

The tests drop and recreate the WordPress tables in the configured database on every run, so give them a database of their own. `tests/bootstrap.php` registers the folder that holds the checkout as a theme folder and activates the theme by the checkout's folder name. WordPress skips theme folders whose names start with a dot, so run the tests from a checkout whose folder name does not.

`.aagh/pre-commit` runs PHP_CodeSniffer on the staged PHP files outside `vendor/` and names the files `composer run fix` should be run on.

### Index guards

Every shipped folder, `vendor/` included, carries an `index.php` guard so a web server never lists its contents. Add any missing guards with:

```sh
composer install
composer run index.php
git ls-tree -d -r --name-only "$(git write-tree)" vendor | sed 's|$|/index.php|' | xargs git add --
git checkout -- vendor && git clean -fdx vendor
```

Run it after adding a folder, and after any update that changes a package in `vendor/`, once the updated `vendor/` is staged. Composer replaces a package's whole folder when it reinstalls it, which drops the guards inside. The `git ls-tree` line stages the guards only in the `vendor/` folders the index already holds. The last command then removes the guards added to the development tools.

### Continuous integration

The `Checks` workflow (`.github/workflows/checks.yml`) runs on every pull request to `main`, on every push to `main`, and on demand. It has one job per PHP version, each with a MariaDB service container. Each job from PHP 8.2 up runs `composer install` from the lock and `composer run setup` against that database, then:

- `composer run lint` and `composer run analyse` on PHP 8.2 and 8.6 only. Their results come from configuration, not from the PHP that runs them: PHPStan analyses for the `config.platform.php` version in `composer.json`, and PHPCompatibility checks the `testVersion` in `phpcs.xml`. The newest PHP is there to catch the tools themselves breaking on a new release.
- `composer run test` on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, every released minor version that `composer.json` allows.

The `PHP 7.4` job installs the tools on PHP 8.2, switches to PHP 7.4, checks that it runs on 7.4, and runs only `php tests/smoke74.php`.

The install adds the development tools over `vendor/` on the runner only; the workflow never commits or pushes anything.

The jobs set PHP up with `shivammathur/setup-php`, which uses the development `php.ini` with `memory_limit=-1` and the latest Composer 2 release. Every action is pinned to a full commit SHA, with the release in a comment.

To read a result, open the pull request's checks, or the run under the repository's Actions tab. Each job is listed as `Checks / PHP <version>`, and each step is labelled `Run <command>`, so a failed step is the command to rerun locally on that PHP version. From a terminal:

```sh
gh run list --workflow checks.yml --branch <branch>
gh run view <run-id> --log-failed
```

To rerun, use Re-run jobs on the run page, or `gh run rerun <run-id> --failed`. To run the workflow on a branch without a pull request, use Run workflow on the workflow's Actions page, or `gh workflow run checks.yml --ref <branch>`.

### Refresh the tools and the WordPress pin

Refresh both in the same change:

1. Run `composer update themeplate/tester --with-all-dependencies`. Name the package: a bare `composer update` also moves CardanoPress past the minimum release that `composer.json` declares and `composer.lock` pins, and can update the packages the theme ships. Raise that constraint and pin only in a change that needs a newer CardanoPress.
2. Read the locked stubs version with `composer show php-stubs/wordpress-stubs`.
3. In the `setup` script in `composer.json`, set `--wp-version` to the latest WordPress `X.Y.Z` release of the same `X.Y` minor.
4. Delete `.cache/`, run `composer install` to restore the core copy in it, then run `composer run setup` with your database settings. Check that `.cache/wordpress/wp-includes/version.php` reports the pinned version: setup matches it as a prefix against the releases wordpress.org currently offers, so a pin such as `6.9.1` could install `6.9.12`.
5. Run `composer run lint`, `composer run analyse` and `composer run test`.
6. Commit `composer.json` and `composer.lock` together, and check that `git diff -- vendor` is empty after putting the committed `vendor/` back.

## Releases

A release is the archive GitHub builds for the tag, which `update-data.json` links to. What the archive leaves out is set by `export-ignore` in `.gitattributes`. Add every new tooling-only file or folder there, so it never reaches a site.
