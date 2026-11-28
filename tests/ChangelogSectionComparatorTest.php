<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use ClaudioDekker\ChangelogUpdater\ChangelogSectionComparator;
use PHPUnit\Framework\Attributes\Test;

class ChangelogSectionComparatorTest extends TestCase
{
    #[Test]
    public function it_compares_the_added_section(): void
    {
        $this->assertEquals(0, ChangelogSectionComparator::compare('Added', 'Added'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Added', 'Changed'));
    }

    #[Test]
    public function it_compares_the_changed_section(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Changed', 'Added'));
        $this->assertEquals(0, ChangelogSectionComparator::compare('Changed', 'Changed'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Changed', 'Deprecated'));
    }

    #[Test]
    public function it_compares_the_deprecated_section(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Deprecated', 'Changed'));
        $this->assertEquals(0, ChangelogSectionComparator::compare('Deprecated', 'Deprecated'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Deprecated', 'Removed'));
    }

    #[Test]
    public function it_compares_the_removed_section(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Removed', 'Deprecated'));
        $this->assertEquals(0, ChangelogSectionComparator::compare('Removed', 'Removed'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Removed', 'Fixed'));
    }

    #[Test]
    public function it_compares_the_fixed_section(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Fixed', 'Removed'));
        $this->assertEquals(0, ChangelogSectionComparator::compare('Fixed', 'Fixed'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Fixed', 'Security'));
    }

    #[Test]
    public function it_compares_the_security_section(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Security', 'Fixed'));
        $this->assertEquals(0, ChangelogSectionComparator::compare('Security', 'Security'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Security', 'Custom'));
    }

    #[Test]
    public function it_compares_the_custom_sections_to_standard_sections(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Custom', 'Added'));
        $this->assertEquals(1, ChangelogSectionComparator::compare('Custom', 'Changed'));
        $this->assertEquals(1, ChangelogSectionComparator::compare('Custom', 'Deprecated'));
        $this->assertEquals(1, ChangelogSectionComparator::compare('Custom', 'Removed'));
        $this->assertEquals(1, ChangelogSectionComparator::compare('Custom', 'Fixed'));
        $this->assertEquals(1, ChangelogSectionComparator::compare('Custom', 'Security'));

        $this->assertEquals(-1, ChangelogSectionComparator::compare('Added', 'Custom'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Changed', 'Custom'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Deprecated', 'Custom'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Removed', 'Custom'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Fixed', 'Custom'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Security', 'Custom'));
    }

    #[Test]
    public function it_compares_the_sections_outside_keep_a_changelog_as_custom_sections(): void
    {
        $this->assertEquals(1, ChangelogSectionComparator::compare('Optimized', 'Security'));
        $this->assertEquals(-1, ChangelogSectionComparator::compare('Optimized', 'Reverted'));
    }

    #[Test]
    public function it_compares_custom_sections_into_alphabetical_order(): void
    {
        $this->assertEquals(-1, ChangelogSectionComparator::compare('CustomA', 'CustomB'));
        $this->assertEquals(1, ChangelogSectionComparator::compare('CustomB', 'CustomA'));
        $this->assertEquals(0, ChangelogSectionComparator::compare('CustomA', 'CustomA'));
    }
}
