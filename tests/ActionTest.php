<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ActionTest extends TestCase
{
    /**
     * The path of the changelog file the action updates.
     */
    protected string $changelog;

    /**
     * Write a changelog with one unreleased entry.
     */
    protected function setUp(): void
    {
        $this->changelog = tempnam(sys_get_temp_dir(), 'changelog');

        file_put_contents($this->changelog, "# Changelog\n\n## Unreleased\n\n### Added\n\n- Existing entry\n");
    }

    /**
     * Remove the changelog file.
     */
    protected function tearDown(): void
    {
        unlink($this->changelog);
    }

    #[Test]
    public function it_adds_the_entry_to_the_bottom_of_the_section_by_default(): void
    {
        $exitCode = $this->runAction('Added', 'New entry', 'https://github.com/acme/app/pull/42', '');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString(
            "### Added\n\n- Existing entry\n- New entry ([#42](https://github.com/acme/app/pull/42))\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    public function it_adds_the_entry_to_the_top_of_the_section_when_the_position_is_top(): void
    {
        $exitCode = $this->runAction('Added', 'New entry', 'https://github.com/acme/app/pull/42', 'top');

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString(
            "### Added\n\n- New entry ([#42](https://github.com/acme/app/pull/42))\n- Existing entry\n",
            file_get_contents($this->changelog),
        );
    }

    #[Test]
    #[DataProvider('unknownPositions')]
    public function it_refuses_an_unknown_position_and_leaves_the_changelog_alone(string $position): void
    {
        $exitCode = $this->runAction('Added', 'New entry', 'https://github.com/acme/app/pull/42', $position);

        $this->assertSame(1, $exitCode);
        $this->assertSame("# Changelog\n\n## Unreleased\n\n### Added\n\n- Existing entry\n", file_get_contents($this->changelog));
    }

    /**
     * Get the positions the action does not accept.
     */
    public static function unknownPositions(): array
    {
        return ['a word' => ['middle'], 'zero' => ['0']];
    }

    /**
     * Run the action against the changelog and get its exit code.
     */
    protected function runAction(string $section, string $title, string $link, string $position): int
    {
        $command = [PHP_BINARY, __DIR__.'/../action.php', $this->changelog, $section, $title, $link, $position];

        exec(implode(' ', array_map('escapeshellarg', $command)).' 2>&1', $output, $exitCode);

        return $exitCode;
    }
}
