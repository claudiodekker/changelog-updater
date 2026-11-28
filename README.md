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

A pull request that is closed without being merged, or whose labels and title name no changelog section, leaves the changelog as it is. So does a pull request with the `skip-changelog` label, whatever its other labels and title.

### Labels

The first label on the pull request that maps to a section decides where its entry goes. Each section is one of the six that [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/) defines:

| Section    | Labels                                                                       |
|------------|------------------------------------------------------------------------------|
| Added      | `enhancement`, `feature`                                                     |
| Changed    | `change`, `improvement`, `optimization`, `performance`, `refactor`, `revert` |
| Deprecated | `deprecation`, `deprecated`                                                  |
| Fixed      | `bug`, `bugfix`, `fix`, `patch`                                              |
| Removed    | `removal`                                                                    |
| Security   | `security`                                                                   |

To use your own labels, give the action a map, one `label: Section` pair per line. It replaces the map above:

```yaml
      - uses: claudiodekker/changelog-updater@v2
        with:
          labels: |
            type/feature: Added
            type/bug: Fixed
```

Each release's sections are written in the order Keep a Changelog lists them: Added, Changed, Deprecated, Removed, Fixed and Security. Any other section, from your own map or already in the file, comes after them in alphabetical order.

### Conventional Commits titles

A pull request without a label for a section can still be placed by its title, when the title has the [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) form `type(scope)!: description`. The type decides the section:

| Section     | Types                                           |
|-------------|-------------------------------------------------|
| Added       | `feat`                                          |
| Changed     | `perf`, `refactor`, `revert`                    |
| Fixed       | `fix`                                           |
| No entry    | `build`, `chore`, `ci`, `docs`, `style`, `test` |

A label that maps to a section wins over the title. The scope and a `!` do not change the section. The entry's text is the description without the prefix, starting with a capital letter, so a pull request titled `fix(docker): publish images only for version tags` is added as:

```markdown
### Fixed

- Publish images only for version tags ([#15](https://github.com/acme/app/pull/15))
```

The prefix is removed from the entry whether a label or the title decided its section. A title that is not in this form, or has another type, leaves the section to the labels.

### Requiring a changelog entry

Add the `pull_request` trigger to the same workflow, and the action also runs while a pull request is open:

```yaml
on:
  pull_request:
    types: [opened, edited, labeled, unlabeled, reopened, synchronize]
  pull_request_target:
    types: [closed]
  release:
    types: [published]
```

On an open pull request the action changes and commits nothing. It passes when a label maps to a section, using your own `labels` map when you give one, when the title has one of the types above, including those that get no entry, or when the pull request has the `skip-changelog` label. Otherwise it fails, and its message names the labels and title types it accepts. It runs again whenever the labels or the title change, so a title edited back out of the Conventional Commits form fails it again.

To block merging until it passes, open your repository's Settings, then Branches, add or edit the rule for your default branch, turn on "Require status checks to pass before merging", and pick the `changelog` job from the list. The job shows up there once it has run on a pull request.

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
