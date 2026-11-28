# Changelog Updater

A GitHub Action that keeps your `CHANGELOG.md` up to date in the [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/) format. Each merged pull request becomes an entry under "Unreleased", and each published release moves those entries under a heading of its own. You can [see an example of what this looks like here](https://github.com/claudiodekker/changelog-updater-example).

## Setup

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

When a pull request titled `feat: add dark mode` is merged, the action adds it under "Unreleased", then commits and pushes the changelog:

```markdown
## Unreleased

### Added

- Add dark mode ([#42](https://github.com/acme/app/pull/42))
```

When you then publish the `v1.4.0` release, those entries move under a heading for it, dated the day the release was published, in UTC:

```markdown
## Unreleased


## [v1.4.0](https://github.com/acme/app/releases/tag/v1.4.0) - 2026-11-28

### Added

- Add dark mode ([#42](https://github.com/acme/app/pull/42))
```

## Where an entry goes

A merged pull request's section comes from its labels or its title. A title in the [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) form, `type(scope)!: description`, is placed by its type. When a label matches too, the label wins:

| Section    | Labels                                                                       | Title types                                     |
|------------|------------------------------------------------------------------------------|-------------------------------------------------|
| Added      | `enhancement`, `feature`                                                     | `feat`                                          |
| Changed    | `change`, `improvement`, `optimization`, `performance`, `refactor`, `revert` | `perf`, `refactor`, `revert`                    |
| Deprecated | `deprecation`, `deprecated`                                                  |                                                 |
| Removed    | `removal`                                                                    |                                                 |
| Fixed      | `bug`, `bugfix`, `fix`, `patch`                                              | `fix`                                           |
| Security   | `security`                                                                   |                                                 |
| No entry   | `skip-changelog`                                                             | `build`, `chore`, `ci`, `docs`, `style`, `test` |

The entry's text is the title. When the title starts with one of the types in the table, that prefix is removed and the rest starts with a capital letter, whichever of the two placed it. A description whose second letter is already a capital, such as `iOS crash on launch`, keeps its case.

A `!` before the colon, as in `feat!: drop the v1 API`, marks a breaking change. Its entry starts with `**Breaking:** `, as in `- **Breaking:** Drop the v1 API`, and goes in the section of its type, or under Changed for a type in the `No entry` row. A label that maps to a section still decides the section, and the entry is still marked. Only the title is read, so a `BREAKING CHANGE:` footer in the pull request's description does not mark it.

A pull request that is closed without being merged, or that neither its labels nor its title place, leaves the changelog as it is. Sections are written in the order of the table, and any other section, from your own map or already in the file, comes after them in alphabetical order.

To use your own labels, give the action a map of `label: Section` pairs, one per line. It replaces the labels in the table, while the title types and `skip-changelog` keep working:

```yaml
      - uses: claudiodekker/changelog-updater@v2
        with:
          labels: |
            type/feature: Added
            type/bug: Fixed
```

## Releases

A published release moves the entries under "Unreleased" into a heading for its tag, linked to the release's page. A pre-release, such as `v2.0.0-beta.1`, leaves the changelog alone unless you set `prereleases: true`. A release whose version is lower than the highest version among the changelog's headings, such as `v1.2.5` published from a maintenance branch after `v2.0.0`, also leaves it alone, so the entries under "Unreleased" stay for the next release on the default branch. That holds when an earlier backport heads the file too, and headings that are not versions, such as `Nightly`, are left out of the comparison. A tag that is not a version, such as `nightly`, fails the step.

A changelog that links its version headings through link references at the end of the file, as the [Keep a Changelog example](https://keepachangelog.com/en/1.1.0/) does, keeps them. The new heading links through a new reference instead, and the version is written the way the headings before it write theirs, with or without a leading `v`. When `[unreleased]` compares the previous tag with `HEAD`, the new reference compares the previous tag with the new one, and `[unreleased]` moves on to the new tag. Publishing `v1.4.0` turns this:

```markdown
## [Unreleased]

### Added

- Add dark mode ([#42](https://github.com/acme/app/pull/42))


## [1.3.0] - 2026-10-02

### Fixed

- Fix the login redirect ([#40](https://github.com/acme/app/pull/40))

[unreleased]: https://github.com/acme/app/compare/v1.3.0...HEAD
[1.3.0]: https://github.com/acme/app/compare/v1.2.0...v1.3.0
```

into this:

```markdown
## [Unreleased]


## [1.4.0] - 2026-11-28

### Added

- Add dark mode ([#42](https://github.com/acme/app/pull/42))


## [1.3.0] - 2026-10-02

### Fixed

- Fix the login redirect ([#40](https://github.com/acme/app/pull/40))

[unreleased]: https://github.com/acme/app/compare/v1.4.0...HEAD
[1.4.0]: https://github.com/acme/app/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/acme/app/compare/v1.2.0...v1.3.0
```

Without such an `[unreleased]` reference, the new reference links to the release's page. An `[unreleased]` reference that compares nothing yet, such as `[unreleased]: https://github.com/acme/app/commits/HEAD` before the first release, starts comparing the new tag with `HEAD` when the release link is the release's page, so the next release gets a comparison.

A changelog whose latest heading links inline keeps getting inline links, even when other references, such as `[@bob]: https://github.com/bob`, end the file. Those stay as they are. Before the first release, only an `[unreleased]` reference makes the heading link through a reference.

The heading is committed after the release is published, so the tagged commit itself still lists those entries under "Unreleased". If the tag must include the finished changelog, add the heading yourself before you create the release, and the action leaves it as it is.

## Requiring a changelog entry

To check pull requests while they are open, add the `pull_request` trigger:

```yaml
on:
  pull_request:
    types: [opened, edited, labeled, unlabeled, reopened, synchronize]
  pull_request_target:
    types: [closed]
  release:
    types: [published]
```

An open pull request passes when a label or its title's type is in the table, `No entry` included, and fails otherwise, naming what it accepts. Nothing is written.

### Making the check required, or protecting your branch

A ruleset that requires the check, or a branch that takes no direct pushes, also rejects the changelog commit the action pushes after a merge. There are two ways around that.

**Open a pull request instead.** Set `commit: false` and open one with the change. The job needs `pull-requests: write`, and "Allow GitHub Actions to create and approve pull requests" in the repository's Actions settings. GitHub runs no checks on a pull request opened this way, so a required check has to be bypassed to merge it.

```yaml
      - uses: claudiodekker/changelog-updater@v2
        with:
          commit: false
      - uses: peter-evans/create-pull-request@v7
        with:
          branch: changelog
          title: "chore: update changelog"
```

**Push with a deploy key.** The changelog then lands on its own, and the ruleset keeps applying to everyone else.

1. Run `ssh-keygen -t ed25519 -N '' -f changelog-key`. Add `changelog-key.pub` under Settings → Deploy keys with write access, add `changelog-key` as the secret `CHANGELOG_DEPLOY_KEY`, and delete both files.
2. Replace the workflow from Setup with the one below.
3. Require the `changelog` check in a ruleset for your default branch, under Settings → Rules → Rulesets, and add deploy keys to its bypass list. That covers every write deploy key, so keep this one the only one. A classic branch protection rule cannot let a deploy key through.

```yaml
name: Changelog

on:
  pull_request:
    types: [opened, edited, labeled, unlabeled, reopened, synchronize]
  pull_request_target:
    types: [closed]
  release:
    types: [published]

jobs:
  changelog:
    runs-on: ubuntu-latest
    permissions:
      contents: read
    outputs:
      commit: ${{ steps.commit.outputs.sha }}
    steps:
      - uses: actions/checkout@v4
        with:
          ref: ${{ github.event.repository.default_branch }}
          persist-credentials: false
      - uses: claudiodekker/changelog-updater@v2
        with:
          commit: false
      - id: commit
        run: echo "sha=$(git rev-parse HEAD)" >> "$GITHUB_OUTPUT"
      - if: github.event_name != 'pull_request'
        uses: actions/upload-artifact@v4
        with:
          name: changelog
          path: CHANGELOG.md

  push:
    needs: changelog
    if: github.event_name != 'pull_request'
    runs-on: ubuntu-latest
    permissions:
      contents: read
    steps:
      - uses: actions/checkout@v4
        with:
          ref: ${{ github.event.repository.default_branch }}
          ssh-key: ${{ secrets.CHANGELOG_DEPLOY_KEY }}
      - uses: actions/download-artifact@v4
        with:
          name: changelog
          path: ${{ runner.temp }}/changelog
      - env:
          COMMIT: ${{ needs.changelog.outputs.commit }}
        run: |
          test "$(git rev-parse HEAD)" = "$COMMIT"
          cp "$RUNNER_TEMP/changelog/CHANGELOG.md" CHANGELOG.md
          git diff --quiet -- CHANGELOG.md && exit 0
          git config user.name 'github-actions[bot]'
          git config user.email '41898282+github-actions[bot]@users.noreply.github.com'
          git commit -m 'Update changelog' -- CHANGELOG.md
          git push origin HEAD:${{ github.event.repository.default_branch }}
```

The key stays in the `push` job, which takes only `CHANGELOG.md` from the first. If others have write access, put the secret in an environment limited to your default branch and release tags, and give the `push` job `environment:` with its name.

## Configuration

Every input is optional.

| Input            | Default          | Description                                                                 |
|------------------|------------------|-----------------------------------------------------------------------------|
| `file`           | `./CHANGELOG.md` | The changelog file.                                                         |
| `entry-position` | `bottom`         | Where a new entry goes in its section: `top` or `bottom`.                   |
| `labels`         | The table above  | Your own labels, one `label: Section` pair per line.                        |
| `prereleases`    | `false`          | Whether a published pre-release also gets a heading.                        |
| `commit`         | `true`           | Whether the action commits and pushes the changelog. Set it to `false` to commit it in a later step yourself, as in [Requiring a changelog entry](#requiring-a-changelog-entry). |

## Upgrading from v1

Replace your v1 workflow with the one under Setup. The action now reads the pull request and commits the changelog itself, so the shell step that mapped labels to sections, the inputs that passed the pull request through and the commit step all go.

Until you do, a v1 workflow keeps working. Its `section`, `entry-text` and `entry-link` inputs still override what the action would take from the pull request. Your own commit step finds nothing left to commit: remove it, or set `commit: false` to keep it.
