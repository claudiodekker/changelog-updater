<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ChangelogActionTest extends TestCase
{
    /**
     * The changelog the action starts from.
     */
    protected const CHANGELOG = "# Changelog\n\n## Unreleased\n\n### Added\n\n- Existing entry\n\n\n## v1.2.0 - 2025-08-12\n\n### Fixed\n\n- Old fix\n";

    /**
     * The path of the changelog file the action updates.
     */
    protected string $changelog;

    /**
     * The output of the last run of the action.
     */
    protected string $output = '';

    /**
     * Write the changelog the action starts from.
     */
    protected function setUp(): void
    {
        $this->changelog = tempnam(sys_get_temp_dir(), 'changelog');

        file_put_contents($this->changelog, static::CHANGELOG);
    }

    /**
     * Remove the changelog file.
     */
    protected function tearDown(): void
    {
        unlink($this->changelog);
    }

    #[Test]
    public function it_adds_a_merged_pull_request_to_the_section_of_its_label(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['documentation', 'bug']));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- Existing entry\n\n".
            "### Fixed\n\n".
            "- Add dark mode ([#42](https://github.com/acme/app/pull/42))\n\n\n".
            "## v1.2.0 - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_writes_the_default_title_and_description_into_an_empty_changelog(): void
    {
        file_put_contents($this->changelog, '');

        $exitCode = $this->runAction($this->mergedPullRequest(['enhancement']));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n".
            "All notable changes to this project will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),\n".
            "and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- Add dark mode ([#42](https://github.com/acme/app/pull/42))\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_adds_the_entry_under_its_empty_section_heading_and_keeps_the_other_empty_headings(): void
    {
        file_put_contents($this->changelog, "# Changelog\n\n## Unreleased\n\n### Added\n\n### Fixed\n\n\n## v1.0.0 - 2025-01-01\n\n### Added\n\n- Old\n");

        $exitCode = $this->runAction($this->mergedPullRequest(['enhancement']));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- Add dark mode ([#42](https://github.com/acme/app/pull/42))\n\n".
            "### Fixed\n\n\n".
            "## v1.0.0 - 2025-01-01\n\n".
            "### Added\n\n".
            "- Old\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_writes_the_default_title_and_description_above_a_changelog_without_a_title(): void
    {
        file_put_contents($this->changelog, "## [Unreleased]\n\n### Added\n\n- Existing entry\n\n\n## [1.0.0] - 2025-01-01\n\n### Fixed\n\n- Old fix\n");

        $exitCode = $this->runAction($this->mergedPullRequest([], 'fix: crash on launch'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n".
            "All notable changes to this project will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),\n".
            "and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).\n\n".
            "## [Unreleased]\n\n".
            "### Added\n\n".
            "- Existing entry\n\n".
            "### Fixed\n\n".
            "- Crash on launch ([#42](https://github.com/acme/app/pull/42))\n\n\n".
            "## [1.0.0] - 2025-01-01\n\n".
            "### Fixed\n\n".
            "- Old fix\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_adds_the_entry_to_the_top_of_its_section_when_the_position_is_top(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['enhancement']), ['ENTRY_POSITION' => 'top']);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Added\n\n- Add dark mode ([#42](https://github.com/acme/app/pull/42))\n- Existing entry\n", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_refuses_an_unknown_position(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['enhancement']), ['ENTRY_POSITION' => 'middle']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_the_pull_request_was_closed_without_merging(): void
    {
        $event = $this->mergedPullRequest(['enhancement']);
        $event['pull_request']['merged'] = false;

        $exitCode = $this->runAction($event);

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    #[DataProvider('eventsAfterClosing')]
    public function it_leaves_the_changelog_alone_when_a_closed_pull_request_changes_afterwards(string $action, bool $merged): void
    {
        $event = $this->mergedPullRequest(['enhancement']);
        $event['action'] = $action;
        $event['pull_request']['merged'] = $merged;

        $exitCode = $this->runAction($event);

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    /**
     * Get the pull request events that can follow its closing, with whether it was merged.
     */
    public static function eventsAfterClosing(): array
    {
        return [
            'edited after merging' => ['edited', true],
            'labeled after merging' => ['labeled', true],
            'unlabeled after merging' => ['unlabeled', true],
            'synchronized after merging' => ['synchronize', true],
            'edited after closing without merging' => ['edited', false],
            'labeled after closing without merging' => ['labeled', false],
            'unlabeled after closing without merging' => ['unlabeled', false],
            'synchronized after closing without merging' => ['synchronize', false],
        ];
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_no_label_maps_to_a_section(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['documentation']));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_adds_a_merged_pull_request_to_the_section_of_its_title_type(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['documentation'], 'feat(action): add a thing'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- Existing entry\n".
            "- Add a thing ([#42](https://github.com/acme/app/pull/42))\n\n\n".
            "## v1.2.0 - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_keeps_the_case_of_a_brand_name_that_starts_the_title_description(): void
    {
        $this->runAction($this->mergedPullRequest([], 'fix: iOS crash on launch'));
        $exitCode = $this->runAction($this->mergedPullRequest([], 'fix: add dark mode'));

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Fixed\n\n- iOS crash on launch ([#42](https://github.com/acme/app/pull/42))\n- Add dark mode ([#42](https://github.com/acme/app/pull/42))\n\n\n## v1.2.0", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_puts_the_label_section_over_the_title_type_and_removes_the_prefix(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['bug'], 'feat(docker): publish images only for version tags'));

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Added\n\n- Existing entry\n\n### Fixed\n\n- Publish images only for version tags ([#42](https://github.com/acme/app/pull/42))\n\n\n## v1.2.0", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_marks_a_breaking_change_and_adds_it_to_the_section_of_its_title_type(): void
    {
        $this->runAction($this->mergedPullRequest([], 'feat!: drop the v1 API'));
        $exitCode = $this->runAction($this->mergedPullRequest([], 'fix(api)!: reject empty names'));

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Added\n\n- Existing entry\n- **Breaking:** Drop the v1 API ([#42](https://github.com/acme/app/pull/42))\n\n### Fixed\n\n- **Breaking:** Reject empty names ([#42](https://github.com/acme/app/pull/42))\n\n\n## v1.2.0", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_adds_a_breaking_change_of_a_type_without_an_entry_under_changed(): void
    {
        $checkExitCode = $this->runAction($this->openPullRequest([], 'chore!: drop support for Node 14'));
        $exitCode = $this->runAction($this->mergedPullRequest([], 'chore!: drop support for Node 14'));

        $this->assertSame(0, $checkExitCode);
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Added\n\n- Existing entry\n\n### Changed\n\n- **Breaking:** Drop support for Node 14 ([#42](https://github.com/acme/app/pull/42))\n\n\n## v1.2.0", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_marks_a_breaking_change_and_adds_it_to_the_section_of_its_label(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['bug'], 'feat!: drop the v1 API'));

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Added\n\n- Existing entry\n\n### Fixed\n\n- **Breaking:** Drop the v1 API ([#42](https://github.com/acme/app/pull/42))\n\n\n## v1.2.0", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_adds_performance_refactor_and_revert_changes_under_changed(): void
    {
        foreach (['perf: speed up the parser', 'refactor: split the parser', 'revert: undo the parser split'] as $title) {
            $this->runAction($this->mergedPullRequest([], $title));
        }

        foreach (['improvement', 'optimization', 'performance', 'refactor', 'revert'] as $label) {
            $this->runAction($this->mergedPullRequest([$label], "Apply the $label"));
        }

        $this->assertStringContainsString(
            "### Added\n\n".
            "- Existing entry\n\n".
            "### Changed\n\n".
            "- Speed up the parser ([#42](https://github.com/acme/app/pull/42))\n".
            "- Split the parser ([#42](https://github.com/acme/app/pull/42))\n".
            "- Undo the parser split ([#42](https://github.com/acme/app/pull/42))\n".
            "- Apply the improvement ([#42](https://github.com/acme/app/pull/42))\n".
            "- Apply the optimization ([#42](https://github.com/acme/app/pull/42))\n".
            "- Apply the performance ([#42](https://github.com/acme/app/pull/42))\n".
            "- Apply the refactor ([#42](https://github.com/acme/app/pull/42))\n".
            "- Apply the revert ([#42](https://github.com/acme/app/pull/42))\n\n\n".
            "## v1.2.0",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_writes_the_keep_a_changelog_sections_in_order_followed_by_other_sections_alphabetically(): void
    {
        file_put_contents($this->changelog, "# Changelog\n\n## Unreleased\n\n### Reverted\n\n- Old revert\n\n### Security\n\n- Old patch\n\n### Fixed\n\n- Old fix\n\n### Optimized\n\n- Old speed-up\n\n### Added\n\n- Old feature\n");

        $exitCode = $this->runAction($this->mergedPullRequest(['change'], 'Rework the settings page'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- Old feature\n\n".
            "### Changed\n\n".
            "- Rework the settings page ([#42](https://github.com/acme/app/pull/42))\n\n".
            "### Fixed\n\n".
            "- Old fix\n\n".
            "### Security\n\n".
            "- Old patch\n\n".
            "### Optimized\n\n".
            "- Old speed-up\n\n".
            "### Reverted\n\n".
            "- Old revert\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_the_title_type_gets_no_entry(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['documentation'], 'docs: fix a typo'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_the_title_type_is_unknown(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest([], 'wip: add dark mode'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_a_merged_pull_request_has_the_skip_label(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['bug', 'Skip-Changelog'], 'feat: add a thing'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_passes_an_open_pull_request_whose_label_maps_to_a_section(): void
    {
        $exitCode = $this->runAction($this->openPullRequest(['documentation', 'bug']));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_passes_an_open_pull_request_whose_title_type_maps_to_a_section(): void
    {
        $exitCode = $this->runAction($this->openPullRequest(['documentation'], 'feat(action): add a thing'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_passes_an_open_pull_request_whose_title_type_gets_no_entry(): void
    {
        $exitCode = $this->runAction($this->openPullRequest([], 'docs: fix a typo'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_passes_an_open_pull_request_with_the_skip_label(): void
    {
        $exitCode = $this->runAction($this->openPullRequest(['skip-changelog']));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_fails_an_open_pull_request_when_neither_a_label_nor_the_title_maps_to_a_section(): void
    {
        $exitCode = $this->runAction($this->openPullRequest(['documentation'], 'wip: add dark mode'));

        $this->assertSame(1, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
        $this->assertSame(
            'Neither a label nor the title of the pull request maps to a changelog section. '.
            'Add one of the labels [bug, bugfix, change, deprecated, deprecation, enhancement, feature, fix, improvement, optimization, patch, performance, refactor, removal, revert, security, skip-changelog], '.
            'or start the title with one of the types [build, chore, ci, docs, feat, fix, perf, refactor, revert, style, test], as in [feat: add dark mode].',
            $this->output,
        );
    }

    #[Test]
    public function it_checks_an_open_pull_request_against_the_given_label_map(): void
    {
        $passingExitCode = $this->runAction($this->openPullRequest(['kind/feature']), ['LABELS' => "kind/feature: Added\nkind/bug: Fixed"]);
        $failingExitCode = $this->runAction($this->openPullRequest(['enhancement']), ['LABELS' => "kind/feature: Added\nkind/bug: Fixed"]);

        $this->assertSame(0, $passingExitCode);
        $this->assertSame(1, $failingExitCode);
        $this->assertStringContainsString('Add one of the labels [kind/bug, kind/feature, skip-changelog]', $this->output);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_maps_labels_to_sections_with_the_given_map(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['enhancement', 'kind/security']), ['LABELS' => "kind/security: Security\n"]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Security\n\n- Add dark mode ([#42](https://github.com/acme/app/pull/42))\n", file_get_contents($this->changelog));
        $this->assertStringContainsString("### Added\n\n- Existing entry\n\n### Security", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_refuses_a_label_map_it_cannot_read(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['enhancement']), ['LABELS' => 'kind/security']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_takes_the_section_and_entry_from_the_inputs_over_the_pull_request(): void
    {
        $exitCode = $this->runAction($this->mergedPullRequest(['documentation']), [
            'SECTION' => 'changed',
            'ENTRY_TEXT' => 'Rework the settings page',
            'ENTRY_LINK' => 'https://github.com/acme/app/pull/43',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Changed\n\n- Rework the settings page ([#43](https://github.com/acme/app/pull/43))\n", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_adds_the_entry_from_the_inputs_outside_a_pull_request(): void
    {
        $exitCode = $this->runAction([], ['SECTION' => 'Fixed', 'ENTRY_TEXT' => 'Fix the login form']);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("### Fixed\n\n- Fix the login form\n\n\n## v1.2.0", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_refuses_to_add_an_entry_without_its_text_outside_a_pull_request(): void
    {
        $exitCode = $this->runAction([], ['SECTION' => 'Fixed']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_marks_the_unreleased_changes_as_released_when_a_release_is_published(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('v1.3.0'));

        $this->assertSame(0, $exitCode);
        $this->assertMatchesRegularExpression(
            '/^# Changelog\n\n## Unreleased\n\n\n## \[v1\.3\.0\]\(https:\/\/github\.com\/acme\/app\/releases\/tag\/v1\.3\.0\) - \d{4}-\d{2}-\d{2}\n\n### Added\n\n- Existing entry\n\n\n## v1\.2\.0 - 2025-08-12\n/',
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_dates_the_release_heading_with_the_utc_day_the_release_was_published(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('v1.3.0', publishedAt: '2026-03-02T01:30:00+02:00'));

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("\n## [v1.3.0](https://github.com/acme/app/releases/tag/v1.3.0) - 2026-03-01\n", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_dates_the_release_heading_with_the_utc_day_of_the_run_when_the_event_has_no_publish_time(): void
    {
        $heading = "\n## [v1.3.0](https://github.com/acme/app/releases/tag/v1.3.0) - ";
        $dayBefore = gmdate('Y-m-d');

        $exitCode = $this->runAction($this->publishedRelease('v1.3.0'));
        $dayAfter = gmdate('Y-m-d');

        $this->assertSame(0, $exitCode);
        $this->assertThat(file_get_contents($this->changelog), $this->logicalOr(
            $this->stringContains($heading.$dayBefore."\n"),
            $this->stringContains($heading.$dayAfter."\n"),
        ));
    }

    #[Test]
    public function it_links_the_release_heading_to_the_given_release_link(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('v1.3.0'), ['RELEASE_LINK' => 'https://github.com/acme/app/compare/v1.2.0...v1.3.0']);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("\n## [v1.3.0](https://github.com/acme/app/compare/v1.2.0...v1.3.0) - ", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_links_the_release_heading_through_a_link_reference_when_the_changelog_ends_in_them(): void
    {
        file_put_contents($this->changelog, $this->loadFixture('keep-a-changelog.md'));

        $exitCode = $this->runAction($this->publishedRelease('v1.2.0'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            str_replace('2026-11-28', gmdate('Y-m-d'), $this->loadFixture('keep-a-changelog-released.md')),
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_it_already_holds_the_release(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('1.2.0'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    #[DataProvider('releasesWrittenWithoutAPatchVersion')]
    public function it_leaves_the_changelog_alone_when_it_already_holds_the_release_without_a_patch_version(string $heading, string $tag): void
    {
        $changelog = "# Changelog\n\n## Unreleased\n\n### Added\n\n- Existing entry\n\n\n## $heading - 2026-10-02\n\n### Fixed\n\n- Old fix\n";
        file_put_contents($this->changelog, $changelog);

        $exitCode = $this->runAction($this->publishedRelease($tag));

        $this->assertSame(0, $exitCode);
        $this->assertSame($changelog, file_get_contents($this->changelog));
    }

    /**
     * Get the headings of releases written without a patch version, with a tag that publishes the same version.
     */
    public static function releasesWrittenWithoutAPatchVersion(): array
    {
        return [
            'two parts' => ['[1.1]', '1.1'],
            'two parts, tagged with a v prefix' => ['[1.1]', 'v1.1'],
            'a calendar version' => ['2024.11', '2024.11'],
        ];
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_a_release_lower_than_the_latest_is_published(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('v1.1.5'));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
        $this->assertSame('Release [v1.1.5] is lower than the latest release in the changelog, so the changelog is left alone.', $this->output);
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_a_release_lower_than_a_version_below_the_top_heading_is_published(): void
    {
        $changelog = "# Changelog\n\n## Unreleased\n\n### Added\n\n- Trunk feature for 2.1\n\n\n## v1.2.5 - 2026-11-20\n\n### Fixed\n\n- Backported fix\n\n\n## v2.0.0 - 2026-11-01\n\n### Added\n\n- New entry\n";
        file_put_contents($this->changelog, $changelog);

        $exitCode = $this->runAction($this->publishedRelease('v1.2.6'));

        $this->assertSame(0, $exitCode);
        $this->assertSame($changelog, file_get_contents($this->changelog));
        $this->assertSame('Release [v1.2.6] is lower than the latest release in the changelog, so the changelog is left alone.', $this->output);
    }

    #[Test]
    public function it_leaves_the_changelog_alone_when_a_pre_release_is_published(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('v1.3.0-beta.1', prerelease: true));

        $this->assertSame(0, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    #[Test]
    public function it_marks_a_pre_release_when_pre_releases_are_turned_on(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('v1.3.0-beta.1', prerelease: true), ['PRERELEASES' => 'true']);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString("## Unreleased\n\n\n## [v1.3.0-beta.1](https://github.com/acme/app/releases/tag/v1.3.0-beta.1) - ", file_get_contents($this->changelog));
    }

    #[Test]
    public function it_marks_the_unreleased_changes_as_released_when_a_pre_release_becomes_a_full_release(): void
    {
        $publishedAt = '2026-12-01T10:00:00Z';

        $this->runAction($this->publishedRelease('v2.0.0', prerelease: true, publishedAt: $publishedAt));
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));

        $exitCode = $this->runAction($this->fullRelease('v2.0.0', $publishedAt));

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "# Changelog\n\n## Unreleased\n\n\n## [v2.0.0](https://github.com/acme/app/releases/tag/v2.0.0) - 2026-12-01\n\n### Added\n\n- Existing entry\n\n\n## v1.2.0 - 2025-08-12\n\n### Fixed\n\n- Old fix\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    #[DataProvider('releasesThatAlreadyHaveTheirHeading')]
    public function it_adds_no_second_heading_when_a_release_that_has_one_is_reported_as_a_full_release(bool $prerelease, string $prereleases): void
    {
        $publishedAt = '2026-12-01T10:00:00Z';
        $inputs = ['PRERELEASES' => $prereleases];

        $this->runAction($this->publishedRelease('v2.0.0', $prerelease, $publishedAt), $inputs);

        $changelog = file_get_contents($this->changelog);
        $this->assertSame(1, substr_count($changelog, '## [v2.0.0]'));

        $exitCode = $this->runAction($this->fullRelease('v2.0.0', $publishedAt), $inputs);

        $this->assertSame(0, $exitCode);
        $this->assertSame($changelog, file_get_contents($this->changelog));
        $this->assertSame('The changelog already holds release [v2.0.0], so it is left alone.', $this->output);
    }

    /**
     * Get the releases that get their heading when they are published, with the [prereleases] input that allows it.
     */
    public static function releasesThatAlreadyHaveTheirHeading(): array
    {
        return [
            'a full release published directly' => [false, 'false'],
            'a pre-release with pre-releases turned on' => [true, 'true'],
        ];
    }

    #[Test]
    public function it_refuses_a_release_that_is_not_a_version(): void
    {
        $exitCode = $this->runAction($this->publishedRelease('nightly'));

        $this->assertSame(1, $exitCode);
        $this->assertSame(static::CHANGELOG, file_get_contents($this->changelog));
    }

    /**
     * Get the event of a merged pull request with the given labels and title.
     *
     * @param  list<string>  $labels
     * @return array<string, mixed>
     */
    protected function mergedPullRequest(array $labels, string $title = 'Add dark mode'): array
    {
        return [
            'action' => 'closed',
            'number' => 42,
            'pull_request' => [
                'html_url' => 'https://github.com/acme/app/pull/42',
                'labels' => array_map(fn (string $label) => ['name' => $label], $labels),
                'merged' => true,
                'state' => 'closed',
                'title' => $title,
            ],
        ];
    }

    /**
     * Get the event of an open pull request with the given labels and title.
     *
     * @param  list<string>  $labels
     * @return array<string, mixed>
     */
    protected function openPullRequest(array $labels, string $title = 'Add dark mode'): array
    {
        $event = $this->mergedPullRequest($labels, $title);
        $event['action'] = 'edited';
        $event['pull_request']['merged'] = false;
        $event['pull_request']['state'] = 'open';

        return $event;
    }

    /**
     * Get the event of a published release, or pre-release, with the given tag and the time it was published.
     *
     * @return array<string, mixed>
     */
    protected function publishedRelease(string $tag, bool $prerelease = false, ?string $publishedAt = null): array
    {
        $event = [
            'action' => 'published',
            'release' => [
                'html_url' => "https://github.com/acme/app/releases/tag/$tag",
                'prerelease' => $prerelease,
                'tag_name' => $tag,
            ],
        ];

        if ($publishedAt) {
            $event['release']['published_at'] = $publishedAt;
        }

        return $event;
    }

    /**
     * Get the event of a release that went live as, or was changed to, a full release.
     *
     * @return array<string, mixed>
     */
    protected function fullRelease(string $tag, string $publishedAt): array
    {
        $event = $this->publishedRelease($tag, publishedAt: $publishedAt);
        $event['action'] = 'released';

        return $event;
    }

    /**
     * Run the action for the given event and inputs, and get its exit code.
     *
     * @param  array<string, mixed>  $event
     * @param  array<string, string>  $inputs
     */
    protected function runAction(array $event, array $inputs = []): int
    {
        $eventFile = tempnam(sys_get_temp_dir(), 'event');

        file_put_contents($eventFile, json_encode($event, JSON_THROW_ON_ERROR));

        $env = ['GITHUB_EVENT_PATH' => $eventFile, 'INPUT_FILE' => $this->changelog];

        foreach ($inputs as $name => $value) {
            $env['INPUT_'.$name] = $value;
        }

        $output = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];

        $process = proc_open(
            [PHP_BINARY, __DIR__.'/../changelog.php'],
            $output,
            $pipes,
            null,
            $env,
        );

        $this->output = stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);

        $exitCode = proc_close($process);

        unlink($eventFile);

        return $exitCode;
    }
}
