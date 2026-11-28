<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use ClaudioDekker\ChangelogUpdater\Changelog;
use ClaudioDekker\ChangelogUpdater\ChangelogParser;
use ClaudioDekker\ChangelogUpdater\Components\Anchor;
use ClaudioDekker\ChangelogUpdater\Components\Entry;
use ClaudioDekker\ChangelogUpdater\Components\Release;
use ClaudioDekker\ChangelogUpdater\Components\Section;
use ClaudioDekker\ChangelogUpdater\Exceptions\ReleaseNotFoundException;
use PharIo\Version\InvalidVersionException;

class ChangelogTest extends TestCase
{
    /** @test */
    public function it_formats_the_release(): void
    {
        $changelog = Changelog::make('Release Notes for 10.x', '')
            ->setUnreleased(Release::make(Anchor::make('https://github.com/laravel/framework/compare/v10.0.3...10.x', 'Unreleased')))
            ->addRelease(Release::make(Anchor::make('https://github.com/laravel/framework/compare/v10.0.2...v10.0.3', 'v10.0.3 (2023-02-17)'))
                ->addSection(Section::make('Added')
                    ->addEntry(Entry::make('Added missing expression support for pluck in Builder', 'https://github.com/laravel/framework/pull/46146'))
                )
            )
            ->addRelease(Release::make(Anchor::make('https://github.com/laravel/framework/compare/v10.0.1...v10.0.2', 'v10.0.2 (2023-02-16)'))
                ->addSection(Section::make('Added')
                    ->addEntry(Entry::make('Register policies automatically to the gate', 'https://github.com/laravel/framework/pull/46132'))
                )
            )
            ->addRelease(Release::make(Anchor::make('https://github.com/laravel/framework/compare/v10.0.0...v10.0.1', 'v10.0.1 (2023-02-16)'))
                ->addSection(Section::make('Added')
                    ->addEntry(Entry::make('Standard Input can be applied to PendingProcess', 'https://github.com/laravel/framework/pull/46119'))
                )
                ->addSection(Section::make('Fixed')
                    ->addEntry(Entry::make('Fix Expression string casting', 'https://github.com/laravel/framework/pull/46137'))
                )
                ->addSection(Section::make('Changed')
                    ->addEntry(Entry::make('Add AddQueuedCookiesToResponse to middlewarePriority so it is handled in the right place', 'https://github.com/laravel/framework/pull/46130'))
                    ->addEntry(Entry::make('Show queue connection in MonitorCommand', 'https://github.com/laravel/framework/pull/46122'))
                )
            )
            ->addRelease(Release::make(Anchor::make('https://github.com/laravel/framework/compare/v10.0.0...10.x', 'v10.0.0 (2023-02-14)'))
                ->setDescription('Please consult the '.Anchor::make('https://laravel.com/docs/10.x/upgrade', 'upgrade guide').' and '.Anchor::make('https://laravel.com/docs/10.x/releases', 'release notes').' in the official Laravel documentation.')
            );

        $this->assertSame(
            $this->loadFixture('laravel-framework-10.md'),
            (string) $changelog
        );
    }

    /** @test */
    public function it_uses_the_default_keepachangelog_title_and_description(): void
    {
        $changelog = Changelog::make();

        $this->assertSame(
            $this->loadFixture('empty-changelog-default-title-default-description-unreleased-header.md'),
            (string) $changelog
        );
    }

    /** @test */
    public function the_changelog_title_can_be_customized()
    {
        $changelog = Changelog::make('Custom Title');

        $this->assertSame(
            $this->loadFixture('empty-changelog-custom-title-default-description-unreleased-header.md'),
            (string) $changelog
        );
    }

    /** @test */
    public function the_changelog_description_can_be_customized(): void
    {
        $changelog = Changelog::make(null, 'Custom Description');

        $this->assertSame(
            $this->loadFixture('empty-changelog-default-title-custom-description-unreleased-header.md'),
            (string) $changelog
        );
    }

    /** @test */
    public function it_can_find_a_release_from_the_releases(): void
    {
        $changelog = ChangelogParser::parse($this->loadFixture('laravel-framework-10-long.md'));

        $release1015 = "## [v10.5.0 (2023-03-28)](https://github.com/laravel/framework/compare/v10.4.1...v10.5.0)\n".
            "\n".
            "### Added\n".
            "\n".
            "- Added `Illuminate/Cache/CacheManager::setApplication()` ([#46594](https://github.com/laravel/framework/pull/46594))\n".
            "\n".
            "### Changed\n".
            "\n".
            "- Skip `Illuminate/Support/Reflector::isParameterBackedEnumWithStringBackingType` for non ReflectionNamedType ([#46511](https://github.com/laravel/framework/pull/46511))\n".
            "- Replace Deprecated DBAL Comparator creation with schema aware Comparator ([#46517](https://github.com/laravel/framework/pull/46517))\n".
            "- Added Storage::json() method to read and decode a json file ([#46548](https://github.com/laravel/framework/pull/46548))\n".
            "- Force cast json decoded failed_job_ids to array in DatabaseBatchRepository ([#46581](https://github.com/laravel/framework/pull/46581))\n".
            "- Handle empty arrays for DynamoDbStore multi-key operations ([#46579](https://github.com/laravel/framework/pull/46579))\n".
            "- Stop adding constraints twice on *Many to *One relationships via one() ([#46575](https://github.com/laravel/framework/pull/46575))\n".
            "- allow override of the Builder paginate() total ([#46415](https://github.com/laravel/framework/pull/46415))\n".
            "- Add a possibility to set a custom on_stats function for the Http Facade ([#46569](https://github.com/laravel/framework/pull/46569))\n".
            "\n".
            "### Fixed\n".
            "\n".
            "- Fix infinite loading on batches list on Horizon ([#46536](https://github.com/laravel/framework/pull/46536))\n".
            "- Fix whereNull queries with raw expressions for the MySql grammar ([#46538](https://github.com/laravel/framework/pull/46538))\n".
            "- Fix getDirty method when using AsEnumArrayObject / AsEnumCollection ([#46561](https://github.com/laravel/framework/pull/46561))\n".
            "\n";

        $this->assertSame($release1015, (string) $changelog->release('v10.5.0'));
        $this->assertSame($release1015, (string) $changelog->release('10.5'));
        $this->assertSame($release1015, (string) $changelog->release('v10.5'));
        $this->assertNotSame($release1015, (string) $changelog->release('10.5.1'));
        $this->assertNotSame($release1015, (string) $changelog->release('v10.5.1'));
    }

    /** @test */
    public function it_throws_an_exception_when_the_release_could_not_be_found(): void
    {
        $this->expectException(ReleaseNotFoundException::class);
        $this->expectExceptionMessage('Could not find release for version [10.99.9999].');

        $changelog = ChangelogParser::parse($this->loadFixture('laravel-framework-10-long.md'));

        $changelog->release('v10.99.9999');
    }

    /** @test */
    public function it_throws_an_exception_when_the_version_is_not_a_semver_version(): void
    {
        $this->expectException(InvalidVersionException::class);

        $changelog = ChangelogParser::parse($this->loadFixture('laravel-framework-10-long.md'));

        $changelog->release('v10.5.0.1');
    }

    /** @test */
    public function it_can_add_a_change_to_the_changelog(): void
    {
        $changelogA = ChangelogParser::parse($this->loadFixture('tailwindcss.md'));
        $changelogA->unreleased()->section('fixed')->addEntry(Entry::make('Fixed the whole front-end web-design ecosystem', 'https://tailwindcss.com'));

        $this->assertSame(
            $this->loadFixture('tailwindcss-with-changes.md'),
            (string) $changelogA
        );
    }

    /** @test */
    public function it_keeps_the_link_references_at_the_end_when_an_entry_is_added(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## [Unreleased]\n\n### Added\n\n- First entry\n\n[unreleased]: https://github.com/acme/app/compare/v0.1.0...HEAD\n[@octocat]: https://github.com/octocat\n");

        $changelog->unreleased()->section('added')->addEntry('Second entry');

        $this->assertSame(
            "# Changelog\n\n".
            "## [Unreleased]\n\n".
            "### Added\n\n".
            "- First entry\n".
            "- Second entry\n\n".
            "[unreleased]: https://github.com/acme/app/compare/v0.1.0...HEAD\n".
            "[@octocat]: https://github.com/octocat\n",
            (string) $changelog
        );
    }

    /**
     * @test
     *
     * @dataProvider sectionHeadingsInAnotherCase
     */
    public function it_adds_the_entry_under_the_existing_section_heading_written_in_another_case(string $section, string $expected): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n".$section."\n\n\n## v1.0.0 - 2025-01-01\n\n### Fixed\n\n- First fix\n");

        $changelog->unreleased()->section('Added')->addEntry('New entry');

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            $expected."\n\n\n".
            "## v1.0.0 - 2025-01-01\n\n".
            "### Fixed\n\n".
            "- First fix\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_can_reconcile_duplicate_sections_on_change(): void
    {
        $changeLogWithDup = ChangelogParser::parse($this->loadFixture('changelog-with-duplicate-added.md'));

        $changeLogWithDup->unreleased()->section('changed')->addEntry(Entry::make('New change'));

        $expected = $this->loadFixture('changelog-with-duplicate-added-changed.md');
        $actual = (string) $changeLogWithDup;

        // Normalize line endings for comparison
        $expected = str_replace(["\r\n", "\r"], "\n", $expected);
        $actual = str_replace(["\r\n", "\r"], "\n", $actual);

        $this->assertSame($expected, $actual);
    }

    /** @test */
    public function it_releases_the_unreleased_changes_under_a_new_heading(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### Added\n\n- New entry\n\n\n## v1.2.0 - 2025-08-12\n\n### Fixed\n\n- Old fix\n");

        $changelog->cutRelease('[v1.3.0](https://github.com/acme/app/releases/tag/v1.3.0) - 2026-11-28');

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## [v1.3.0](https://github.com/acme/app/releases/tag/v1.3.0) - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## v1.2.0 - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_separates_a_release_without_entries_from_the_next_release_by_two_blank_lines(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## v1.2.0 - 2025-08-12\n\n### Fixed\n\n- Old fix\n");

        $changelog->cutRelease('v1.2.1 - 2026-11-28');

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## v1.2.1 - 2026-11-28\n\n\n".
            "## v1.2.0 - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_releases_a_version_through_its_link_reference_and_moves_the_unreleased_comparison_on(): void
    {
        $changelog = ChangelogParser::parse($this->loadFixture('keep-a-changelog.md'));

        $changelog->cutVersion(
            tag: 'v1.2.0',
            releaseLink: 'https://github.com/olivierlacan/keep-a-changelog/releases/tag/v1.2.0',
            date: '2026-11-28',
        );

        $this->assertSame($this->loadFixture('keep-a-changelog-released.md'), (string) $changelog);
    }

    /** @test */
    public function it_writes_the_version_with_a_v_prefix_when_the_existing_headings_have_one(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## [Unreleased]\n\n### Added\n\n- New entry\n\n\n## [v1.1.0] - 2025-08-12\n\n### Fixed\n\n- Old fix\n\n[unreleased]: https://github.com/acme/app/compare/v1.1.0...HEAD\n[v1.1.0]: https://github.com/acme/app/releases/tag/v1.1.0\n");

        $changelog->cutVersion(
            tag: '1.2.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/1.2.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## [Unreleased]\n\n\n".
            "## [v1.2.0] - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## [v1.1.0] - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n\n".
            "[unreleased]: https://github.com/acme/app/compare/1.2.0...HEAD\n".
            "[v1.2.0]: https://github.com/acme/app/compare/v1.1.0...1.2.0\n".
            "[v1.1.0]: https://github.com/acme/app/releases/tag/v1.1.0\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_links_the_version_reference_to_the_release_page_without_an_unreleased_comparison(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### Added\n\n- New entry\n\n\n## [1.1.0] - 2025-08-12\n\n### Fixed\n\n- Old fix\n\n[1.1.0]: https://github.com/acme/app/releases/tag/v1.1.0\n");

        $changelog->cutVersion(
            tag: 'v1.2.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v1.2.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## [1.2.0] - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## [1.1.0] - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n\n".
            "[1.2.0]: https://github.com/acme/app/releases/tag/v1.2.0\n".
            "[1.1.0]: https://github.com/acme/app/releases/tag/v1.1.0\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_writes_the_version_as_tagged_when_the_changelog_holds_no_release_yet(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## [Unreleased]\n\n### Added\n\n- First entry\n\n[unreleased]: https://github.com/acme/app/compare/v0.0.0...HEAD\n");

        $changelog->cutVersion(
            tag: 'v0.1.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v0.1.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## [Unreleased]\n\n\n".
            "## [v0.1.0] - 2026-11-28\n\n".
            "### Added\n\n".
            "- First entry\n\n".
            "[unreleased]: https://github.com/acme/app/compare/v0.1.0...HEAD\n".
            "[v0.1.0]: https://github.com/acme/app/compare/v0.0.0...v0.1.0\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_starts_comparing_the_unreleased_changes_with_the_first_release(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## [Unreleased]\n\n### Added\n\n- First entry\n\n[unreleased]: https://github.com/acme/app/commits/HEAD\n");

        $changelog->cutVersion(
            tag: 'v1.0.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v1.0.0',
            date: '2026-11-28',
        );
        $changelog->unreleased()->section('Fixed')->addEntry('Second entry');
        $changelog->cutVersion(
            tag: 'v1.1.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v1.1.0',
            date: '2026-12-05',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## [Unreleased]\n\n\n".
            "## [v1.1.0] - 2026-12-05\n\n".
            "### Fixed\n\n".
            "- Second entry\n\n\n".
            "## [v1.0.0] - 2026-11-28\n\n".
            "### Added\n\n".
            "- First entry\n\n".
            "[unreleased]: https://github.com/acme/app/compare/v1.1.0...HEAD\n".
            "[v1.1.0]: https://github.com/acme/app/compare/v1.0.0...v1.1.0\n".
            "[v1.0.0]: https://github.com/acme/app/releases/tag/v1.0.0\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_leaves_an_unreleased_comparison_with_a_branch_as_written(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## [Unreleased]\n\n### Added\n\n- New entry\n\n\n## [1.0.0] - 2026-10-02\n\n### Fixed\n\n- Old fix\n\n[unreleased]: https://github.com/acme/app/compare/v1.0.0...main\n[1.0.0]: https://github.com/acme/app/releases/tag/v1.0.0\n");

        $changelog->cutVersion(
            tag: 'v1.1.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v1.1.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## [Unreleased]\n\n\n".
            "## [1.1.0] - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## [1.0.0] - 2026-10-02\n\n".
            "### Fixed\n\n".
            "- Old fix\n\n".
            "[unreleased]: https://github.com/acme/app/compare/v1.0.0...main\n".
            "[1.1.0]: https://github.com/acme/app/releases/tag/v1.1.0\n".
            "[1.0.0]: https://github.com/acme/app/releases/tag/v1.0.0\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_moves_the_unreleased_comparison_on_whatever_the_case_of_its_label(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## [Unreleased]\n\n### Added\n\n- New entry\n\n\n## [1.1.0] - 2025-08-12\n\n### Fixed\n\n- Old fix\n\n[Unreleased]: https://github.com/acme/app/compare/1.1.0...HEAD\n[1.1.0]: https://github.com/acme/app/releases/tag/1.1.0\n");

        $changelog->cutVersion(
            tag: '1.2.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/1.2.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## [Unreleased]\n\n\n".
            "## [1.2.0] - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## [1.1.0] - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n\n".
            "[Unreleased]: https://github.com/acme/app/compare/1.2.0...HEAD\n".
            "[1.2.0]: https://github.com/acme/app/compare/1.1.0...1.2.0\n".
            "[1.1.0]: https://github.com/acme/app/releases/tag/1.1.0\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_links_the_version_heading_inline_when_the_changelog_has_no_link_references(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### Added\n\n- New entry\n\n\n## v1.2.0 - 2025-08-12\n\n### Fixed\n\n- Old fix\n");

        $changelog->cutVersion(
            tag: 'v1.3.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v1.3.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## [v1.3.0](https://github.com/acme/app/releases/tag/v1.3.0) - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## v1.2.0 - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_links_the_version_heading_inline_when_the_latest_heading_links_inline_and_other_references_end_the_changelog(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### Added\n\n- New entry\n\n\n## [v1.1.0](https://github.com/acme/app/releases/tag/v1.1.0) - 2025-08-12\n\n### Fixed\n\n- Old fix by [@bob]\n\n[@bob]: https://github.com/bob\n");

        $changelog->cutVersion(
            tag: 'v1.2.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v1.2.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## [v1.2.0](https://github.com/acme/app/releases/tag/v1.2.0) - 2026-11-28\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## [v1.1.0](https://github.com/acme/app/releases/tag/v1.1.0) - 2025-08-12\n\n".
            "### Fixed\n\n".
            "- Old fix by [@bob]\n\n".
            "[@bob]: https://github.com/bob\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_links_the_first_version_heading_inline_when_no_unreleased_reference_ends_the_changelog(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### Added\n\n- First entry by [@bob]\n\n[@bob]: https://github.com/bob\n");

        $changelog->cutVersion(
            tag: 'v0.1.0',
            releaseLink: 'https://github.com/acme/app/releases/tag/v0.1.0',
            date: '2026-11-28',
        );

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## [v0.1.0](https://github.com/acme/app/releases/tag/v0.1.0) - 2026-11-28\n\n".
            "### Added\n\n".
            "- First entry by [@bob]\n\n".
            "[@bob]: https://github.com/bob\n",
            (string) $changelog
        );
    }

    /** @test */
    public function it_determines_if_it_holds_a_release_whose_heading_links_through_a_reference(): void
    {
        $changelog = ChangelogParser::parse($this->loadFixture('keep-a-changelog.md'));

        $this->assertTrue($changelog->hasRelease('v1.1.1'));
        $this->assertTrue($changelog->hasRelease('1.1.0'));
        $this->assertFalse($changelog->hasRelease('v1.2.0'));
    }

    /** @test */
    public function it_determines_if_it_holds_a_release_for_the_exact_version(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## [v1.3.0-beta.1](https://github.com/acme/app/releases/tag/v1.3.0-beta.1) - 2026-11-01\n\n### Added\n\n- Beta entry\n\n\n## 1.2.10 - 2025-08-12\n\n### Fixed\n\n- Old fix\n\n\n## V1.1.0 - 2025-01-01\n\n### Added\n\n- First entry\n");

        $this->assertTrue($changelog->hasRelease('v1.3.0-beta.1'));
        $this->assertTrue($changelog->hasRelease('v1.2.10'));
        $this->assertTrue($changelog->hasRelease('v1.1.0'));
        $this->assertFalse($changelog->hasRelease('v1.3.0'));
        $this->assertFalse($changelog->hasRelease('1.2.1'));
    }

    /**
     * Get the section headings written in another case than the section they are looked up by, with what they hold once an entry is added.
     */
    public static function sectionHeadingsInAnotherCase(): array
    {
        return [
            'an empty heading' => ['### added', "### added\n\n- New entry"],
            'a heading with entries' => ["### added\n\n- Existing entry", "### added\n\n- Existing entry\n- New entry"],
        ];
    }

    /** @test */
    public function it_determines_if_a_version_is_lower_than_its_latest_release(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## [v2.0.0](https://github.com/acme/app/releases/tag/v2.0.0) - 2026-11-01\n\n### Added\n\n- New entry\n\n\n## 1.2.10 - 2025-08-12\n\n### Fixed\n\n- Old fix\n");

        $this->assertTrue($changelog->isLowerThanLatestRelease('v1.2.11'));
        $this->assertTrue($changelog->isLowerThanLatestRelease('2.0.0-beta.1'));
        $this->assertFalse($changelog->isLowerThanLatestRelease('v2.0.1'));
        $this->assertFalse($changelog->isLowerThanLatestRelease('v2.0.0'));
    }

    /** @test */
    public function it_compares_a_version_with_the_highest_version_among_its_releases(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## Nightly - 2026-11-25\n\n### Added\n\n- Nightly entry\n\n\n## v1.2.5 - 2026-11-20\n\n### Fixed\n\n- Backported fix\n\n\n## v2.0.0 - 2026-11-01\n\n### Added\n\n- New entry\n");

        $this->assertTrue($changelog->isLowerThanLatestRelease('v1.2.6'));
        $this->assertTrue($changelog->isLowerThanLatestRelease('v1.9.9'));
        $this->assertFalse($changelog->isLowerThanLatestRelease('v2.0.0'));
        $this->assertFalse($changelog->isLowerThanLatestRelease('v2.1.0'));
    }

    /** @test */
    public function it_counts_no_version_as_lower_when_none_of_its_releases_is_a_version(): void
    {
        $withoutReleases = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### Added\n\n- New entry\n");
        $withNightly = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## Nightly - 2026-11-01\n\n### Added\n\n- New entry\n");

        $this->assertFalse($withoutReleases->isLowerThanLatestRelease('v0.0.1'));
        $this->assertFalse($withNightly->isLowerThanLatestRelease('v0.0.1'));
    }

    /** @test */
    public function it_determines_if_it_holds_a_release_written_without_a_patch_version(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## [1.1] - 2026-10-02\n\n### Fixed\n\n- Old fix\n");

        $this->assertTrue($changelog->hasRelease('1.1'));
        $this->assertTrue($changelog->hasRelease('v1.1.0'));
        $this->assertFalse($changelog->hasRelease('1.1.1'));
    }

    /** @test */
    public function it_takes_no_heading_that_is_not_a_version_as_a_release(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## [Unreleased]\n\n### Added\n\n- Stray entry\n\n\n## Notes\n\n### Fixed\n\n- Old fix\n");

        $this->assertFalse($changelog->hasRelease('1.0.0'));
    }
}
