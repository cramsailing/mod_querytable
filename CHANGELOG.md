# Changelog

All notable changes are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- PSR-12 coding style check (PHP_CodeSniffer), static analysis (PHPStan, level 5) and `.editorconfig`, run in CI.
- Repository documentation: security policy, contributing guide, code of conduct, issue and pull request templates, code owners, Dependabot for GitHub Actions.
- Release workflow: pushing a `v*` tag builds the zip and publishes a GitHub release with a SHA-256 checksum.

## [1.0.0] - 2026-11-28

First public version.

### Added

- Shows the result of a read-only SQL query as a searchable, sortable, paged table; prints all matching rows.
- Query guard, escaped output, and only Super Users can add or change a query.
- Optional tools to move ARI Data Tables modules across, with dry run, backup and rollback.

[Unreleased]: https://github.com/cramsailing/mod_querytable/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/cramsailing/mod_querytable/releases/tag/v1.0.0
