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
| `prereleases`    | `false`                                       | Whether a published pre-release, such as `v2.0.0-beta.1`, also moves the unreleased changes under its heading. |
| `commit`         | `true`                                        | Whether the action commits and pushes the changelog. Set it to `false` to leave the change for a later step to commit, such as on a protected branch. |

### Protected branches

When your default branch does not accept direct pushes, the action's push fails. Set `commit: false`, and open a pull request with the change in a later step instead. That step also needs `pull-requests: write` in the job's permissions, and "Allow GitHub Actions to create and approve pull requests" turned on in the repository's Actions settings:

```yaml
      - uses: claudiodekker/changelog-updater@v2
        with:
          commit: false
      - uses: peter-evans/create-pull-request@v7
        with:
          branch: changelog
          title: Update changelog
```

### Releases and tags

The action commits the release heading after the release is published, so the tagged commit itself still lists those changes under "Unreleased". If the tag must hold the finished changelog, add the heading yourself before you create the release. When the changelog already has a heading for the release's version, the action leaves it as it is. A release whose tag is not a version, such as `nightly`, fails the step.

### Upgrading from v1

Replace your v1 workflow with the one above. It maps the labels and reads the pull request for you, so the shell step that mapped labels to sections, the inputs that passed the pull request through and the commit step all go.

Until you do, a v1 workflow keeps working. Its `section`, `entry-text` and `entry-link` inputs are still read, and override the section, text and link the action would otherwise take from the pull request's labels, title and URL. The action now commits and pushes the changelog itself, which leaves your own commit step with nothing to commit. Remove that step, or set `commit: false` to keep it.
