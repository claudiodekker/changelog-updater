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
    types: [published, released]

concurrency:
  group: changelog-${{ github.event.release.tag_name || github.run_id }}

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

In a public repository, also add the policy under [Public repositories](#public-repositories), or the workflow cannot run after a merge.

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

A published release moves the entries under "Unreleased" into a heading for its tag, linked to the release's page. A pre-release, such as `v2.0.0-beta.1`, leaves the changelog alone unless you set `prereleases: true`. When you later mark that pre-release as a full release, its heading is added then, dated the day the release was published, unless it already has one. A release whose version is lower than the highest version among the changelog's headings, such as `v1.2.5` published from a maintenance branch after `v2.0.0`, also leaves it alone, so the entries under "Unreleased" stay for the next release on the default branch. That holds when an earlier backport heads the file too, and headings that are not versions, such as `Nightly`, are left out of the comparison. A tag that is not a version, such as `nightly`, fails the step.

GitHub reports a full release as both `published` and `released`, so it starts the workflow twice. The `concurrency` setting makes the second run wait for the first, find the heading and change nothing. GitHub reads the workflow from the release's tag, so a tag made before you added `released` does not start it.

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

To also check pull requests while they are open, add the `pull_request` trigger:

```yaml
on:
  pull_request:
    types: [opened, edited, labeled, unlabeled, reopened, synchronize]
  pull_request_target:
    types: [closed]
  release:
    types: [published, released]
```

A pull request passes when a label or its title's type is in the table above, and fails otherwise.

A ruleset that requires this check, or a branch that takes no direct pushes, also rejects the changelog commit the action pushes after a merge. Either:

- **Push with a deploy key:** use [`examples/required-check.yml`](examples/required-check.yml) as your workflow, and follow the three setup steps at its top.
- **Open a pull request instead:** set `commit: false` and add a pull request step, with `pull-requests: write` and "Allow GitHub Actions to create and approve pull requests" turned on. Pull requests opened by a workflow get no checks, so this one needs a bypass to merge.

  ```yaml
        - uses: claudiodekker/changelog-updater@v2
          with:
            commit: false
        - uses: peter-evans/create-pull-request@v7
          with:
            branch: changelog
            title: "chore: update changelog"
  ```

## Public repositories

GitHub blocks the `pull_request_target` event in public repositories unless an Actions policy allows it. Without one, the run after each merge fails at startup and adds no entry. The changelog workflow is safe to allow, because it checks out your default branch and reads only the pull request's title and labels, so no code from the pull request runs.

To allow it, open your repository's Settings → Actions → Policies and add a policy that:

- targets `.github/workflows/changelog.yml`, and no other workflow;
- ticks "Restrict events" and allows `pull_request`, `pull_request_target` and `release`.

Or create the same policy from [`examples/changelog-policy.json`](examples/changelog-policy.json) with the GitHub CLI, from your repository's folder:

```shell
curl -sL https://raw.githubusercontent.com/claudiodekker/changelog-updater/master/examples/changelog-policy.json \
  | gh api -X POST 'repos/{owner}/{repo}/actions/policies' --input -
```

The policy allows only the events it lists, so when you make the workflow start on another event, add that event to the policy too.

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

A changelog that still opens with the description v1 wrote, word for word, links Keep a Changelog 1.1.0 instead of 1.0.0 after the next run. A description you edited stays as you wrote it.
