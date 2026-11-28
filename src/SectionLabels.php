<?php

namespace ClaudioDekker\ChangelogUpdater;

use Illuminate\Support\Str;
use InvalidArgumentException;

class SectionLabels
{
    /**
     * The changelog section of each label, keyed by the label in lowercase.
     *
     * @var array<string, string>
     */
    protected array $sections;

    /**
     * Create a map of labels to changelog sections.
     *
     * @param  array<string, string>  $sections
     */
    protected function __construct(array $sections)
    {
        $this->sections = array_change_key_case($sections);
    }

    /**
     * Get the map of the labels GitHub and most projects use.
     */
    public static function default(): static
    {
        return new static([
            'bug' => 'Fixed',
            'bugfix' => 'Fixed',
            'change' => 'Changed',
            'deprecated' => 'Deprecated',
            'deprecation' => 'Deprecated',
            'enhancement' => 'Added',
            'feature' => 'Added',
            'fix' => 'Fixed',
            'improvement' => 'Optimized',
            'optimization' => 'Optimized',
            'patch' => 'Fixed',
            'performance' => 'Optimized',
            'refactor' => 'Optimized',
            'removal' => 'Removed',
            'revert' => 'Reverted',
            'security' => 'Security',
        ]);
    }

    /**
     * Parse a map with one "label: Section" pair per line.
     *
     * @throws \InvalidArgumentException
     */
    public static function parse(string $map): static
    {
        $sections = [];
        $lines = preg_split('/\R/', trim($map));

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            if (! Str::contains($line, ':')) {
                throw new InvalidArgumentException('Label mapping ['.trim($line).'] is not of the form [label: Section].');
            }

            $label = trim(Str::beforeLast($line, ':'));
            $section = trim(Str::afterLast($line, ':'));

            $sections[$label] = $section;
        }

        return new static($sections);
    }

    /**
     * Get the labels that map to a section, in alphabetical order.
     *
     * @return list<string>
     */
    public function labels(): array
    {
        $labels = array_keys($this->sections);

        sort($labels);

        return $labels;
    }

    /**
     * Get the section of the first label that maps to one.
     *
     * @param  list<string>  $labels
     */
    public function sectionFor(array $labels): ?string
    {
        foreach ($labels as $label) {
            if ($section = $this->sections[Str::lower($label)] ?? null) {
                return $section;
            }
        }

        return null;
    }
}
