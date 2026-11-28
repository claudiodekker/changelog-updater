<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use ClaudioDekker\ChangelogUpdater\SectionLabels;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;

class SectionLabelsTest extends TestCase
{
    #[Test]
    public function it_maps_the_default_labels_to_their_sections(): void
    {
        $labels = SectionLabels::default();

        $this->assertSame('Added', $labels->sectionFor(['enhancement']));
        $this->assertSame('Added', $labels->sectionFor(['feature']));
        $this->assertSame('Fixed', $labels->sectionFor(['bug']));
        $this->assertSame('Fixed', $labels->sectionFor(['bugfix']));
        $this->assertSame('Fixed', $labels->sectionFor(['fix']));
        $this->assertSame('Fixed', $labels->sectionFor(['patch']));
        $this->assertSame('Changed', $labels->sectionFor(['change']));
        $this->assertSame('Changed', $labels->sectionFor(['optimization']));
        $this->assertSame('Changed', $labels->sectionFor(['improvement']));
        $this->assertSame('Changed', $labels->sectionFor(['performance']));
        $this->assertSame('Changed', $labels->sectionFor(['refactor']));
        $this->assertSame('Deprecated', $labels->sectionFor(['deprecation']));
        $this->assertSame('Deprecated', $labels->sectionFor(['deprecated']));
        $this->assertSame('Changed', $labels->sectionFor(['revert']));
        $this->assertSame('Removed', $labels->sectionFor(['removal']));
        $this->assertSame('Security', $labels->sectionFor(['security']));
    }

    #[Test]
    public function it_takes_the_first_label_that_maps_to_a_section(): void
    {
        $section = SectionLabels::default()->sectionFor(['documentation', 'Bug', 'enhancement']);

        $this->assertSame('Fixed', $section);
    }

    #[Test]
    public function it_finds_no_section_when_no_label_maps_to_one(): void
    {
        $section = SectionLabels::default()->sectionFor(['documentation', 'question']);

        $this->assertNull($section);
    }

    #[Test]
    public function it_lists_its_labels_in_alphabetical_order(): void
    {
        $labels = SectionLabels::parse("kind/feature: Added\nKind/Bug: Fixed")->labels();

        $this->assertSame(['kind/bug', 'kind/feature'], $labels);
    }

    #[Test]
    public function it_parses_a_map_of_labels_to_sections(): void
    {
        $labels = SectionLabels::parse("kind/feature: Added\n\n  kind/bug :  Fixed  \n");

        $this->assertSame('Added', $labels->sectionFor(['kind/feature']));
        $this->assertSame('Fixed', $labels->sectionFor(['Kind/Bug']));
        $this->assertNull($labels->sectionFor(['enhancement']));
    }

    #[Test]
    public function it_refuses_a_map_line_without_a_section(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Label mapping [kind/feature] is not of the form [label: Section].');

        SectionLabels::parse("kind/bug: Fixed\nkind/feature");
    }
}
