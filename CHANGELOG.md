# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Unreleased


## [v2.2.4](https://github.com/claudiodekker/changelog-updater/compare/v2.2.3...v2.2.4) - 2026-12-20

### Fixed

- Add the heading when a pre-release becomes a full release ([#44](https://github.com/claudiodekker/changelog-updater/pull/44))


## [v2.2.3](https://github.com/claudiodekker/changelog-updater/compare/v2.2.2...v2.2.3) - 2026-11-29

### Fixed

- Update the Keep a Changelog 1.0.0 default description to 1.1.0 ([#39](https://github.com/claudiodekker/changelog-updater/pull/39))


## [v2.2.2](https://github.com/claudiodekker/changelog-updater/compare/v2.2.1...v2.2.2) - 2026-11-29

### Fixed

- Keep earlier copies of an entry's link in its text ([#38](https://github.com/claudiodekker/changelog-updater/pull/38))


## [v2.2.1](https://github.com/claudiodekker/changelog-updater/compare/v2.2.0...v2.2.1) - 2026-11-29

### Fixed

- Keep an entry's text intact when it holds a bracket before its link ([#37](https://github.com/claudiodekker/changelog-updater/pull/37))


## [v2.2.0](https://github.com/claudiodekker/changelog-updater/compare/v2.1.0...v2.2.0) - 2026-11-28

### Changed

- **Breaking:** Require PHP 8.5 and update every dependency and action to its latest version ([#35](https://github.com/claudiodekker/changelog-updater/pull/35))

### Fixed

- Compare a release with the previous version tag, not the major tag ([#34](https://github.com/claudiodekker/changelog-updater/pull/34))


## [v2.1.0](https://github.com/claudiodekker/changelog-updater/compare/v2.0.0...v2.1.0) - 2026-11-28

### Added

- Take the changelog section from Conventional Commits titles, and write only Keep a Changelog sections ([#17](https://github.com/claudiodekker/changelog-updater/pull/17))
- Update the link references when a release is published ([#21](https://github.com/claudiodekker/changelog-updater/pull/21))

### Changed

- Mark breaking changes, leave the changelog alone for backport releases, date a release by when it was published, and keep the case of names like iOS ([#30](https://github.com/claudiodekker/changelog-updater/pull/30))

### Fixed

- Publish images only for version tags ([#15](https://github.com/claudiodekker/changelog-updater/pull/15))
- Write the default title and description into an empty changelog ([#20](https://github.com/claudiodekker/changelog-updater/pull/20))
- Add a pull request's entry only on the event that closes it ([#28](https://github.com/claudiodekker/changelog-updater/pull/28))
- Recognise two-part versions, and start comparing after a first release ([#29](https://github.com/claudiodekker/changelog-updater/pull/29))
- Read changelogs with empty sections, leading blank lines or no title ([#31](https://github.com/claudiodekker/changelog-updater/pull/31))


## [v2.0.0](https://github.com/claudiodekker/changelog-updater/compare/v1.3.0...v2.0.0) - 2026-11-28

### Added

- Add PHP 8.5 Support ([#13](https://github.com/claudiodekker/changelog-updater/pull/13))
- Take the section, text and link of an entry from the merged pull request, so a workflow needs a single step ([#14](https://github.com/claudiodekker/changelog-updater/pull/14))
- Mark the unreleased changes as released when a release is published ([#14](https://github.com/claudiodekker/changelog-updater/pull/14))

### Changed

- The action now commits and pushes the changelog itself. Remove your own commit step, or set `commit: false` to keep it ([#14](https://github.com/claudiodekker/changelog-updater/pull/14))

### Fixed

- Fix the Docker image build on PHP 8.5 ([#13](https://github.com/claudiodekker/changelog-updater/pull/13))


## [v1.3.0](https://github.com/claudiodekker/changelog-updater/compare/v1.2.0...v1.3.0) - 2026-11-28

### Added

- Add `entry-position` input to add new entries to the top of their section ([#12](https://github.com/claudiodekker/changelog-updater/pull/12))


## [v1.2.0](https://github.com/claudiodekker/changelog-updater/compare/v1.1.0...v1.2.0) - 2025-08-12

### Added

- Add PHP 8.4 Support ([#11](https://github.com/claudiodekker/changelog-updater/pull/11))

### Fixed

- Fix issue #9: Data loss with duplicate sections ([#10](https://github.com/claudiodekker/changelog-updater/pull/10))


## [v1.1.0](https://github.com/claudiodekker/changelog-updater/compare/v1.0.0...v1.1.0) - 2024-01-31

### Added

- Add PHP 8.3 Support ([#7](https://github.com/claudiodekker/changelog-updater/pull/7))

### Fixed

- Workflow: Use `pull_request_target` event to prevent permission issues from forks ([#6](https://github.com/claudiodekker/changelog-updater/pull/6))
- Fix issue #9: Data loss with duplicate sections ([#10](https://github.com/claudiodekker/changelog-updater/pull/10)


## [v1.0.0](https://github.com/claudiodekker/changelog-updater/releases/tag/v1.0.0) - 2023-04-11

### Added

- Everything!
- Add Docker Image publisher ([#2](https://github.com/claudiodekker/changelog-updater/pull/2))

### Fixed

- Fix crash when there are no parseable releases ([#1](https://github.com/claudiodekker/changelog-updater/pull/1))
- Action: Fix bug causing Docker image not to be used ([#4](https://github.com/claudiodekker/changelog-updater/pull/4))

### Optimized

- Use pre-built Docker image in Action ([#3](https://github.com/claudiodekker/changelog-updater/pull/3))
