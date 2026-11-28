<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use ClaudioDekker\ChangelogUpdater\ChangelogParser;

class ChangelogParserTest extends TestCase
{
    /**
     * @test
     *
     * @dataProvider fixtures
     */
    public function it_parses_the_changelog(string $fixture): void
    {
        $changelog = $this->loadFixture($fixture);
        $parse = ChangelogParser::parse($changelog);

        $this->assertSame(
            $changelog,
            (string) $parse,
        );
    }

    protected function fixtures(): array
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

    /** @test */
    public function it_parses_a_changelog_without_any_releases(): void
    {
        $this->assertSame(
            $this->loadFixture('empty-changelog-default-title-default-description-unreleased-header.md'),
            (string) ChangelogParser::parse($this->loadFixture('empty-changelog-default-title-default-description.md')),
        );
    }

    /**
     * @test
     *
     * @dataProvider emptyChangelogs
     */
    public function it_gives_an_empty_changelog_the_default_title_and_description(string $contents): void
    {
        $changelog = ChangelogParser::parse($contents);

        $this->assertSame(
            $this->loadFixture('empty-changelog-default-title-default-description-unreleased-header.md'),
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
}
