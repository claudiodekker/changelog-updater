<?php

namespace ClaudioDekker\ChangelogUpdater\Components;

use Stringable;

class Section implements Stringable
{
    public string $title;

    protected array $entries = [];

    protected function __construct(string $title)
    {
        $this->title = trim($title);
    }

    public static function make(string $title): self
    {
        return new static($title);
    }

    public function appendSection(Section $section): self
    {
        $this->entries = array_merge($this->entries, $section->entries);

        return $this;
    }

    public function addEntry(Entry|string $title, string|null $url = null): self
    {
        $this->entries[] = $title instanceof Entry
            ? $title
            : Entry::make($title, $url);

        return $this;
    }

    /**
     * Add an entry above the section's existing entries.
     */
    public function prependEntry(Entry|string $title, string|null $url = null): self
    {
        $entry = $title instanceof Entry
            ? $title
            : Entry::make($title, $url);

        array_unshift($this->entries, $entry);

        return $this;
    }

    /**
     * Get the section as Markdown, which is its heading alone when it holds no entries.
     */
    public function __toString()
    {
        $title = $this->title;

        if (empty($this->entries)) {
            return "### $title\n";
        }

        $entries = implode("\n", $this->entries);

        return "### $title\n\n$entries\n";
    }
}
