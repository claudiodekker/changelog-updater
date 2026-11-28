<?php

namespace ClaudioDekker\ChangelogUpdater\Components;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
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
     * Create a new link references instance.
     *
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
     * Determine if there is an unreleased reference.
     */
    public function hasUnreleased(): bool
    {
        return $this->unreleasedLabel() !== null;
    }

    /**
     * Add the reference of a released version, and move the unreleased comparison on to the version's tag.
     *
     * The reference compares the previous tag with the new one when the unreleased reference holds such a
     * comparison, and links to the release page otherwise. It goes below the unreleased reference. An
     * unreleased reference without a comparison starts comparing from the tag when the release page shows
     * which repository the tag belongs to.
     */
    public function addRelease(string $label, string $tag, string $releaseLink): self
    {
        $unreleasedLabel = $this->unreleasedLabel();
        $comparison = $unreleasedLabel ? $this->comparison($this->references[$unreleasedLabel]) : null;
        $repositoryUrl = $this->repositoryUrl($releaseLink, $tag);

        if ($comparison) {
            [$compareUrl, $previousTag] = $comparison;

            $releaseLink = "$compareUrl$previousTag...$tag";
            $this->references[$unreleasedLabel] = "$compareUrl$tag...HEAD";
        } elseif ($unreleasedLabel
            && $repositoryUrl
            && ! $this->isComparison($this->references[$unreleasedLabel])
        ) {
            $this->references[$unreleasedLabel] = "{$repositoryUrl}compare/$tag...HEAD";
        }

        $labels = array_keys($this->references);
        $offset = $unreleasedLabel ? array_search($unreleasedLabel, $labels, true) + 1 : 0;

        $this->references = array_slice($this->references, 0, $offset, true)
            + [$label => $releaseLink]
            + array_slice($this->references, $offset, null, true);

        return $this;
    }

    /**
     * Get the label of the unreleased reference, as written.
     */
    protected function unreleasedLabel(): ?string
    {
        return Arr::first(
            array_keys($this->references),
            fn (string $label) => Str::lower($label) === 'unreleased',
        );
    }

    /**
     * Get the compare URL and the tag a comparison with HEAD starts from.
     *
     * @return array{0: string, 1: string}|null
     */
    protected function comparison(string $url): ?array
    {
        if (! preg_match('/^(.+\/compare\/)(.+)\.\.\.HEAD$/', $url, $matches)) {
            return null;
        }

        return [$matches[1], $matches[2]];
    }

    /**
     * Determine if the given URL compares two revisions.
     */
    protected function isComparison(string $url): bool
    {
        return Str::contains($url, '/compare/');
    }

    /**
     * Get the URL of the repository, with a trailing slash, whose release page of the given tag is the given URL.
     */
    protected function repositoryUrl(string $releaseLink, string $tag): ?string
    {
        $releasePage = '/releases/tag/'.$tag;
        if (! Str::endsWith($releaseLink, $releasePage)) {
            return null;
        }

        return Str::beforeLast($releaseLink, $releasePage).'/';
    }

    /**
     * Get the link reference definitions, one per line.
     */
    public function __toString(): string
    {
        return Collection::make($this->references)
            ->map(fn (string $url, string $label) => "[$label]: $url")
            ->implode("\n");
    }
}
