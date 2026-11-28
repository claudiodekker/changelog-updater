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

The action can also check pull requests while they are open, so each one gets a place in the changelog before it merges. Most repositories only need the first step. The second makes the check block merging, and the third covers a default branch that takes no direct pushes at all.

### Checking pull requests

Add the `pull_request` trigger to the workflow from Setup:

```yaml
on:
  pull_request:
    types: [opened, edited, labeled, unlabeled, reopened, synchronize]
  pull_request_target:
    types: [closed]
  release:
    types: [published]
```

On an open pull request the action changes nothing. It passes when one of its labels is in the table, or in your own `labels` map instead when you give one, or when its title's type is in the table, `No entry` included. Otherwise it fails, naming what it accepts. It runs again whenever the labels or the title change. Every pull request now shows the result, and merging is not blocked.

### Requiring the check before merging

A required check also applies to pushes. The changelog commit the action pushes after a merge has no passing check of its own, so GitHub rejects it when it is pushed with the workflow's token. A ruleset, unlike a classic branch protection rule, can let a deploy key past the check:

1. Create a key pair: `ssh-keygen -t ed25519 -N '' -C changelog -f changelog-key`.
2. Under Settings → Deploy keys, add `changelog-key.pub` and turn on "Allow write access".
3. Under Settings → Secrets and variables → Actions, add the contents of `changelog-key` as the secret `CHANGELOG_DEPLOY_KEY`. Anyone with write access can read repository secrets, so if others have it, add the key to an environment instead: under Settings → Environments, create one named `changelog`, limit its deployment branches and tags to your default branch and your release tags, add `CHANGELOG_DEPLOY_KEY` there, and give the `push` job below `environment: changelog`. Then delete both files.
4. Replace the workflow from Setup with the one below.
5. Under Settings → Rules → Rulesets, create a ruleset for your default branch with "Require status checks to pass" and the `changelog` check, which is listed once it has run on a pull request, and add deploy keys to its bypass list. Every deploy key with write access then passes the ruleset, so keep this one the only one. If a classic branch protection rule under Settings → Branches already requires the check, remove the check from that rule, since a deploy key cannot be let past it.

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
          BRANCH: ${{ github.event.repository.default_branch }}
          COMMIT: ${{ needs.changelog.outputs.commit }}
        run: |
          test "$(git rev-parse HEAD)" = "$COMMIT" || { echo "$BRANCH moved since the changelog was written."; exit 1; }
          cp "$RUNNER_TEMP/changelog/CHANGELOG.md" CHANGELOG.md
          git diff --quiet -- CHANGELOG.md && exit 0
          git config user.name 'github-actions[bot]'
          git config user.email '41898282+github-actions[bot]@users.noreply.github.com'
          git add CHANGELOG.md
          git commit -m 'Update changelog'
          git push origin "HEAD:refs/heads/$BRANCH"
```

The first job runs the action without the key, and its `changelog` check is the one the ruleset requires. The second job only runs after a merge or a release, and pushes the updated changelog with the key. The key never sits in the same job as the action and its dependencies, because a deploy key on the bypass list can push past every rule in the ruleset, and it does not expire. The second job checks out the default branch itself and pushes only when it is still the commit the first job worked on, and takes nothing from the first job but `CHANGELOG.md`, so neither a branch that moved in between nor anything running in the first job can choose what lands on it. An environment narrows who can reach the key, but a collaborator who can merge a workflow or create a release tag still can, unless the environment requires a reviewer or a tag ruleset limits who creates release tags.

### Branches that take no direct pushes

When your default branch accepts no direct pushes at all, set `commit: false` and open a pull request with the change in a later step instead. That step needs `pull-requests: write` in the job's permissions, and "Allow GitHub Actions to create and approve pull requests" turned on in the repository's Actions settings:

```yaml
      - uses: claudiodekker/changelog-updater@v2
        with:
          commit: false
      - uses: peter-evans/create-pull-request@v7
        with:
          branch: changelog
          title: "chore: update changelog"
```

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
