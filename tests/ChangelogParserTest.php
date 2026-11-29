<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use ClaudioDekker\ChangelogUpdater\ChangelogParser;
use ClaudioDekker\ChangelogUpdater\Components\Anchor;
use ClaudioDekker\ChangelogUpdater\Components\Entry;
use ClaudioDekker\ChangelogUpdater\Components\Section;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ChangelogParserTest extends TestCase
{
    #[Test]
    #[DataProvider('fixtures')]
    public function it_parses_the_changelog(string $fixture): void
    {
        $changelog = $this->loadFixture($fixture);
        $parse = ChangelogParser::parse($changelog);

        $this->assertSame(
            $changelog,
            (string) $parse,
        );
    }

    /**
     * Get the fixtures that are read and written back unchanged.
     */
    public static function fixtures(): array
    {
        return [
            ['empty-changelog-default-title-default-description-unreleased-header.md'],
            ['empty-changelog-default-title-custom-description-unreleased-header.md'],
            ['empty-changelog-custom-title-default-description-unreleased-header.md'],
            ['laravel-framework-10.md'],
            ['tailwindcss.md'],
            ['inertia.md'],
            ['keep-a-changelog.md'],
        ];
    }

    #[Test]
    public function it_parses_a_changelog_without_any_releases(): void
    {
        $this->assertSame(
            $this->loadFixture('empty-changelog-default-title-default-description-unreleased-header.md'),
            (string) ChangelogParser::parse($this->loadFixture('empty-changelog-default-title-default-description.md')),
        );
    }

    #[Test]
    #[DataProvider('emptyChangelogs')]
    public function it_gives_an_empty_changelog_the_default_title_and_description(string $contents): void
    {
        $changelog = ChangelogParser::parse($contents);

        $this->assertSame(
            $this->loadFixture('empty-changelog-default-title-default-description-unreleased-header.md'),
            (string) $changelog,
        );
    }

    #[Test]
    public function it_updates_the_keep_a_changelog_1_0_0_default_description_to_the_current_one(): void
    {
        $changelog = ChangelogParser::parse(
            "# Changelog\n\n".
            "All notable changes to this project will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),\n".
            "and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).\n\n".
            "## Unreleased\n\n".
            "### Fixed\n\n".
            "- First fix\n",
        );

        $this->assertSame(
            "# Changelog\n\n".
            "All notable changes to this project will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),\n".
            "and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).\n\n".
            "## Unreleased\n\n".
            "### Fixed\n\n".
            "- First fix\n",
            (string) $changelog,
        );
    }

    #[Test]
    public function it_keeps_an_edited_description_that_links_keep_a_changelog_1_0_0(): void
    {
        $contents = "# Changelog\n\n".
            "All notable changes to Acme will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),\n".
            "and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).\n\n".
            "## Unreleased\n\n".
            "### Fixed\n\n".
            "- First fix\n";

        $changelog = ChangelogParser::parse($contents);

        $this->assertSame($contents, (string) $changelog);
    }

    #[Test]
    public function it_keeps_a_section_heading_without_entries(): void
    {
        $contents = "# Changelog\n\n## Unreleased\n\n### Added\n\n### Fixed\n\n- New fix\n\n\n## v1.0.0 - 2025-01-01\n\n### Removed\n\n### Security\n";

        $changelog = ChangelogParser::parse($contents);

        $this->assertSame($contents, (string) $changelog);
    }

    #[Test]
    public function it_keeps_an_entry_that_holds_a_bracket_inside_parentheses_before_its_link(): void
    {
        $contents = "# Changelog\n\n## Unreleased\n\n### Added\n\n- Both cover `src` by default, such as `new NoMixedTypes(['app/Billing'])`. ([#8](https://github.com/claudiodekker/laravel-guardrails/pull/8))\n";

        $changelog = ChangelogParser::parse($contents);

        $this->assertSame($contents, (string) $changelog);
    }

    #[Test]
    public function it_keeps_an_earlier_copy_of_an_entrys_link_in_its_text(): void
    {
        $contents = "# Changelog\n\n## Unreleased\n\n### Fixed\n\n- Revert ([#8](https://example.com/pull/8)) ([#8](https://example.com/pull/8))\n";
        $link = Anchor::make('https://example.com/pull/8', '#8');
        $entry = Entry::make('Revert ([#8](https://example.com/pull/8))', $link);

        $changelog = ChangelogParser::parse($contents);

        $this->assertSame($contents, (string) $changelog);
        $this->assertEquals(Section::make('Fixed')->addEntry($entry), $changelog->unreleased()->section('Fixed'));
    }

    #[Test]
    public function it_joins_the_section_headings_of_a_release_that_differ_only_in_case(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n### added\n\n- First entry\n\n### Added\n\n- Second entry\n");

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            "### added\n\n".
            "- First entry\n".
            "- Second entry\n",
            (string) $changelog,
        );
    }

    #[Test]
    public function it_skips_the_blank_lines_the_changelog_opens_with(): void
    {
        $changelog = ChangelogParser::parse("\n\n\n# Changelog\n\n## Unreleased\n\n### Added\n\n- New entry\n");

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- New entry\n",
            (string) $changelog,
        );
    }

    #[Test]
    public function it_reads_the_releases_of_a_changelog_that_opens_with_blank_lines_and_no_title(): void
    {
        $changelog = ChangelogParser::parse("\n\n## Unreleased\n\n### Added\n\n- New entry\n");

        $this->assertSame(
            "# Changelog\n\n".
            "All notable changes to this project will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),\n".
            "and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- New entry\n",
            (string) $changelog,
        );
    }

    #[Test]
    public function it_reads_a_changelog_that_starts_with_a_byte_order_mark(): void
    {
        $changelog = ChangelogParser::parse("\u{FEFF}# Release notes\n\n## Unreleased\n\n### Added\n\n- New entry\n");

        $this->assertSame(
            "# Release notes\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- New entry\n",
            (string) $changelog,
        );
    }

    #[Test]
    public function it_reads_a_title_underlined_with_equals_signs_as_the_title(): void
    {
        $changelog = ChangelogParser::parse("Release notes\n=============\n\nEvery change to this project.\n\n## Unreleased\n\n### Added\n\n- New entry\n\n\n## v1.0.0 - 2025-01-01\n\n### Fixed\n\n- First fix\n");

        $this->assertSame(
            "# Release notes\n\n".
            "Every change to this project.\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## v1.0.0 - 2025-01-01\n\n".
            "### Fixed\n\n".
            "- First fix\n",
            (string) $changelog,
        );
    }

    #[Test]
    #[DataProvider('changelogsWithoutTitle')]
    public function it_keeps_the_lines_before_the_first_release_as_the_description_under_the_default_title(string $header): void
    {
        $changelog = ChangelogParser::parse($header."\n\n## Unreleased\n\n### Added\n\n- New entry\n\n\n## v1.0.0 - 2025-01-01\n\n### Fixed\n\n- First fix\n");

        $this->assertSame(
            "# Changelog\n\n".
            $header."\n\n".
            "## Unreleased\n\n".
            "### Added\n\n".
            "- New entry\n\n\n".
            "## v1.0.0 - 2025-01-01\n\n".
            "### Fixed\n\n".
            "- First fix\n",
            (string) $changelog,
        );
    }

    #[Test]
    public function it_reads_a_release_description_after_several_blank_lines(): void
    {
        $changelog = ChangelogParser::parse("# Changelog\n\n## Unreleased\n\n\n## v1.0.0 - 2025-01-01\n\n\n\nThe first release.\n\n### Added\n\n- First entry\n");

        $this->assertSame(
            "# Changelog\n\n".
            "## Unreleased\n\n\n".
            "## v1.0.0 - 2025-01-01\n\n".
            "The first release.\n\n".
            "### Added\n\n".
            "- First entry\n",
            (string) $changelog,
        );
    }

    /**
     * Get the changelog contents that hold no title or description.
     */
    public static function emptyChangelogs(): array
    {
        return [
            'an empty string' => [''],
            'blank lines only' => ["\n  \n\t\n"],
        ];
    }

    /**
     * Get the lines a changelog without a title opens with.
     */
    public static function changelogsWithoutTitle(): array
    {
        return [
            'prose' => ["Every change to this project.\nWritten by hand."],
            'a hash without a space' => ['#Changelog'],
        ];
    }
}
