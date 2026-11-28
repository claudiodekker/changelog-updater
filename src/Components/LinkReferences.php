<?php

namespace ClaudioDekker\ChangelogUpdater\Components;

use Stringable;

class LinkReferences implements Stringable
{
    /**
     * The link reference definitions, keyed by their label as written.
     *
     * @var array<string, string>
     */
    protected array $references;

    /**
     * @param  array<string, string>  $references
     */
    protected function __construct(array $references)
    {
        $this->references = $references;
    }

    /**
     * Create the link references from their URLs, keyed by label.
     *
     * @param  array<string, string>  $references
     */
    public static function make(array $references = []): static
    {
        return new static($references);
    }

    /**
     * Determine if there are no link references.
     */
    public function isEmpty(): bool
    {
        return $this->references === [];
    }

    /**
     * Get the link reference definitions, one per line.
     */
    public function __toString(): string
    {
        $lines = [];

        foreach ($this->references as $label => $url) {
            $lines[] = "[$label]: $url";
        }

        return implode("\n", $lines);
    }
}
