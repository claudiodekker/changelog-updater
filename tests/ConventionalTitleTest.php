<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use ClaudioDekker\ChangelogUpdater\ConventionalTitle;

class ConventionalTitleTest extends TestCase
{
    /** @test */
    public function it_maps_each_type_to_its_section(): void
    {
        $this->assertSame('Added', ConventionalTitle::parse('feat: add a thing')->section());
        $this->assertSame('Fixed', ConventionalTitle::parse('fix: repair a thing')->section());
        $this->assertSame('Optimized', ConventionalTitle::parse('perf: speed up a thing')->section());
        $this->assertSame('Optimized', ConventionalTitle::parse('refactor: tidy a thing')->section());
        $this->assertSame('Reverted', ConventionalTitle::parse('revert: undo a thing')->section());
    }

    /** @test */
    public function it_maps_the_types_without_an_entry_to_no_section(): void
    {
        foreach (['build', 'chore', 'ci', 'docs', 'style', 'test'] as $type) {
            $title = ConventionalTitle::parse("$type: change a thing");

            $this->assertNotNull($title, "Type [$type] was not read.");
            $this->assertNull($title->section(), "Type [$type] maps to a section.");
        }
    }

    /** @test */
    public function it_takes_the_description_without_the_prefix_starting_with_a_capital(): void
    {
        $title = ConventionalTitle::parse('fix(docker): publish images only for version tags');

        $this->assertSame('Fixed', $title->section());
        $this->assertSame('Publish images only for version tags', $title->description());
    }

    /** @test */
    public function it_maps_a_breaking_change_like_its_type(): void
    {
        $feature = ConventionalTitle::parse('feat!: drop PHP 8.1');
        $fix = ConventionalTitle::parse('fix(api)!: reject empty names');

        $this->assertSame('Added', $feature->section());
        $this->assertSame('Drop PHP 8.1', $feature->description());
        $this->assertSame('Fixed', $fix->section());
        $this->assertSame('Reject empty names', $fix->description());
    }

    /** @test */
    public function it_reads_the_type_in_any_case(): void
    {
        $title = ConventionalTitle::parse('Feat(UI): add dark mode');

        $this->assertSame('Added', $title->section());
        $this->assertSame('Add dark mode', $title->description());
    }

    /** @test */
    public function it_reads_nothing_from_a_title_that_is_not_in_the_form(): void
    {
        $this->assertNull(ConventionalTitle::parse('Add dark mode'));
        $this->assertNull(ConventionalTitle::parse('feat add dark mode'));
        $this->assertNull(ConventionalTitle::parse('feat:add dark mode'));
        $this->assertNull(ConventionalTitle::parse('feat: '));
        $this->assertNull(ConventionalTitle::parse('feat(): add dark mode'));
    }

    /** @test */
    public function it_reads_nothing_from_a_title_with_a_type_outside_the_map(): void
    {
        $this->assertNull(ConventionalTitle::parse('wip: add dark mode'));
        $this->assertNull(ConventionalTitle::parse('security: patch a hole'));
    }

    /** @test */
    public function it_lists_the_types_it_reads(): void
    {
        $types = ConventionalTitle::types();

        $this->assertSame(['build', 'chore', 'ci', 'docs', 'feat', 'fix', 'perf', 'refactor', 'revert', 'style', 'test'], $types);
    }
}
