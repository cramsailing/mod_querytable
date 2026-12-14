# Contributing

Thanks for helping with Query Table.

## Before you start

- For bugs and ideas, open an issue first (use the templates).
- For security problems, follow [SECURITY.md](SECURITY.md) instead.

## Setup

You need PHP 8.3 or later and Node.js 24 or later. There are no other dependencies.

```bash
php tests/run.php                       # PHP tests
node --test tests/js/table.test.js      # JavaScript tests
sh scripts/build.sh                     # build the installable zip into dist/
```

Coding style (PSR-12) and static analysis need the dev tools, installed with Composer:

```bash
composer install
composer cs        # coding style; `composer cs-fix` fixes what it can
composer analyse   # PHPStan, level 5
```

PHPStan reads small stand-ins for the Joomla classes in `tests/stubs/joomla.php`.
If you use a new Joomla class or method, add it there. `.editorconfig` sets
indentation and line endings for most editors.

CI runs all of the above plus `php -l` on every PHP file.

## Making a change

1. Fork the repository and branch from `main`.
2. Keep changes small and focused. Add or update tests for behaviour changes.
3. Add a line under `## [Unreleased]` in [CHANGELOG.md](CHANGELOG.md).
4. Update the README if usage changes.
5. Open a pull request. CI must pass.

Commit messages: a short imperative summary line (for example "Reject
multi-statement queries"), then a body explaining why if it isn't obvious.

Never commit real queries, database dumps, backups or credentials from a live
site. The `.gitignore` blocks the common cases.

## Releasing (maintainers)

1. Move the `Unreleased` entries in the changelog under a new version heading with its date.
2. Set the same version in `src/mod_querytable/mod_querytable.xml` (and the README download name).
3. Merge to `main`, then push a tag `vX.Y.Z`. The Release workflow checks the tag matches the manifest, runs the tests, builds the zip and publishes a GitHub release with the zip, a SHA-256 checksum and the changelog notes.

## Conduct

Be respectful. See [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).
