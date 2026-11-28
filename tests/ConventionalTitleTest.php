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
        $this->assertSame('Changed', ConventionalTitle::parse('perf: speed up a thing')->section());
        $this->assertSame('Changed', ConventionalTitle::parse('refactor: tidy a thing')->section());
        $this->assertSame('Changed', ConventionalTitle::parse('revert: undo a thing')->section());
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
        $this->assertSame('Publish images only for version tags', $title->entry());
    }

    /** @test */
    public function it_keeps_the_case_of_a_description_whose_second_letter_is_uppercase(): void
    {
        $this->assertSame('iOS crash on launch', ConventionalTitle::parse('fix: iOS crash on launch')->description());
        $this->assertSame('Add dark mode', ConventionalTitle::parse('feat: add dark mode')->description());
        $this->assertSame('A11y labels on buttons', ConventionalTitle::parse('fix: a11y labels on buttons')->description());
        $this->assertSame('X', ConventionalTitle::parse('fix: x')->description());
    }

    /** @test */
    public function it_marks_the_entry_of_a_breaking_change_and_keeps_the_section_of_its_type(): void
    {
        $feature = ConventionalTitle::parse('feat!: drop the v1 API');
        $fix = ConventionalTitle::parse('fix(api)!: reject empty names');

        $this->assertSame('Added', $feature->section());
        $this->assertSame('**Breaking:** Drop the v1 API', $feature->entry());
        $this->assertSame('Fixed', $fix->section());
        $this->assertSame('**Breaking:** Reject empty names', $fix->entry());
    }

    /** @test */
    public function it_maps_a_breaking_change_of_a_type_without_an_entry_to_changed(): void
    {
        foreach (['build', 'chore', 'ci', 'docs', 'style', 'test'] as $type) {
            $title = ConventionalTitle::parse("$type!: drop support for Node 14");

            $this->assertSame('Changed', $title->section(), "Type [$type] does not map to Changed.");
            $this->assertSame('**Breaking:** Drop support for Node 14', $title->entry());
        }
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
