# Changelog Updater

A GitHub Action, and the PHP library behind it, that keeps a changelog in the ["Keep a Changelog" 1.0.0](https://keepachangelog.com/en/1.0.0/) format up to date. When a pull request is merged, it adds the pull request to the changelog. When a release is published, it moves the unreleased changes under a heading for that release. You can [see an example of what this looks like here](https://github.com/claudiodekker/changelog-updater-example).

## Usage

Create `.github/workflows/changelog.yml` in your repository:

```yaml
name: Changelog

on:
  pull_request_target:
    types: [closed]
  release:
    types: [published]

jobs:
  changelog:
    runs-on: ubuntu-latest
    permissions:
      contents: write
    steps:
      - uses: actions/checkout@v4
        with:
          ref: ${{ github.event.repository.default_branch }}
      - uses: claudiodekker/changelog-updater@v2
```

When a pull request with the `enhancement` label is merged, the action adds it under "Unreleased", then commits and pushes `CHANGELOG.md`:

```markdown
## Unreleased

### Added

- Add dark mode ([#42](https://github.com/acme/app/pull/42))
```

When you then publish the `v1.4.0` release, the action moves those changes under a heading for it, dated the day it ran:

```markdown
## Unreleased


## [v1.4.0](https://github.com/acme/app/releases/tag/v1.4.0) - 2026-11-28

### Added

- Add dark mode ([#42](https://github.com/acme/app/pull/42))
```

A pull request that is closed without being merged, or that has no label for a changelog section, leaves the changelog as it is.

### Labels

The first label on the pull request that maps to a section decides where its entry goes:

| Section    | Labels                                                    |
|------------|-----------------------------------------------------------|
| Added      | `enhancement`, `feature`                                  |
| Changed    | `change`                                                  |
| Deprecated | `deprecation`, `deprecated`                               |
| Fixed      | `bug`, `bugfix`, `fix`, `patch`                           |
| Optimized  | `improvement`, `optimization`, `performance`, `refactor`  |
| Removed    | `removal`                                                 |
| Reverted   | `revert`                                                  |
| Security   | `security`                                                |

To use your own labels, give the action a map, one `label: Section` pair per line. It replaces the map above:

```yaml
      - uses: claudiodekker/changelog-updater@v2
        with:
          labels: |
            type/feature: Added
            type/bug: Fixed
```

### Inputs

Every input is optional.

| Input            | Default                                       | Description                                                                 |
|------------------|-----------------------------------------------|-----------------------------------------------------------------------------|
| `file`           | `./CHANGELOG.md`                              | The changelog file.                                                         |
| `entry-position` | `bottom`                                      | Where a new entry goes in its section: `top` or `bottom`.                   |
| `labels`         | The map above                                 | The labels that map to each section.                                        |
| `section`        | The section of the pull request's labels      | The section to add the entry to.                                            |
| `entry-text`     | The pull request's title                      | The text of the entry.                                                      |
| `entry-link`     | The pull request's URL                        | The link after the entry.                                                   |
| `release-link`   | The release's URL                             | The link on the release heading, such as a comparison with the last release. |
| `commit`         | `true`                                        | Whether to commit and push the changelog. Set it to `false` to do it yourself. |

### Releases and tags

The action commits the release heading after the release is published, so the tagged commit itself still lists those changes under "Unreleased". If the tag must hold the finished changelog, add the heading yourself before you create the release. When the changelog already has a heading for the release's version, the action leaves it as it is. A release whose tag is not a version, such as `nightly`, fails the step.

### Upgrading from v1

A v1 workflow that passes `section` and `entry-text` keeps working. The action now commits and pushes the changelog itself, so you can remove your commit step, or keep it and set `commit: false`. You can also replace the whole workflow with the one above, which maps the labels for you.
