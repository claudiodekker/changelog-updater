<?php

namespace ClaudioDekker\ChangelogUpdater;

use ClaudioDekker\ChangelogUpdater\Components\Anchor;
use ClaudioDekker\ChangelogUpdater\Components\LinkReferences;
use ClaudioDekker\ChangelogUpdater\Components\Release;
use ClaudioDekker\ChangelogUpdater\Exceptions\ReleaseNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PharIo\Version\InvalidVersionException;
use PharIo\Version\Version;
use Stringable;

class Changelog implements Stringable
{
    protected string $title;

    protected string $description;

    protected Release $unreleased;

    protected Collection $releases;

    /**
     * The link reference definitions that end the changelog.
     */
    protected LinkReferences $linkReferences;

    /**
     * Create a new changelog with the given title and description, or the Keep a Changelog defaults.
     */
    protected function __construct(?string $title = null, ?string $description = null)
    {
        $this->title = $title ?? 'Changelog';
        $this->description = $description ?? "All notable changes to this project will be documented in this file.\n\nThe format is based on ".Anchor::make('https://keepachangelog.com/en/1.1.0/', 'Keep a Changelog').",\nand this project adheres to ".Anchor::make('https://semver.org/spec/v2.0.0.html', 'Semantic Versioning').'.';
        $this->unreleased = Release::make('Unreleased');
        $this->releases = new Collection();
        $this->linkReferences = LinkReferences::make();
    }

    public static function make(?string $title = null, ?string $description = null): static
    {
        return new static($title, $description);
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function setUnreleased(Release $release): self
    {
        $this->unreleased = $release;

        return $this;
    }

    /**
     * Set the link reference definitions that end the changelog.
     */
    public function setLinkReferences(LinkReferences $linkReferences): self
    {
        $this->linkReferences = $linkReferences;

        return $this;
    }

    public function addRelease(Release $release): self
    {
        $this->releases->push($release);

        return $this;
    }

    /**
     * @throws \PharIo\Version\InvalidVersionException
     * @throws \ClaudioDekker\ChangelogUpdater\Exceptions\ReleaseNotFoundException
     */
    public function release(string $search): Release
    {
        $version = (new Version($search))->getVersionString();

        $release = $this->releases->first(fn (Release $release) => Str::startsWith(Str::lower($release->title), [
            $version,
            "v$version",
            "[$version",
            "[v$version",
        ]));

        if (! $release) {
            throw new ReleaseNotFoundException("Could not find release for version [$version].");
        }

        return $release;
    }

    /**
     * Determine if the changelog holds a release for the given version.
     *
     * @throws \PharIo\Version\InvalidVersionException
     */
    public function hasRelease(string $version): bool
    {
        $version = (new Version($version))->getVersionString();

        return $this->releases->contains(fn (Release $release) => $this->normalizedVersion($release) === $version);
    }

    /**
     * Get the version of the given release, written in full, or null when its heading names no version.
     */
    protected function normalizedVersion(Release $release): ?string
    {
        try {
            return (new Version($release->version()))->getVersionString();
        } catch (InvalidVersionException) {
            return null;
        }
    }

    /**
     * Determine if the given version is lower than the highest version among the changelog's releases.
     *
     * @throws \PharIo\Version\InvalidVersionException
     */
    public function isLowerThanLatestRelease(string $version): bool
    {
        $version = new Version($version);

        return $this->versions()->contains(fn (Version $released) => $released->isGreaterThan($version));
    }

    /**
     * Get the versions of the changelog's releases, skipping the releases whose heading is not a version.
     *
     * @return \Illuminate\Support\Collection<int, \PharIo\Version\Version>
     */
    protected function versions(): Collection
    {
        return $this->releases
            ->map(function (Release $release) {
                try {
                    return new Version($release->version());
                } catch (InvalidVersionException) {
                    return null;
                }
            })
            ->filter()
            ->values();
    }

    /**
     * Release the unreleased changes under the given title, and start an empty unreleased section above them.
     */
    public function cutRelease(string $title): self
    {
        $unreleasedTitle = $this->unreleased->title;

        $this->unreleased->title = $title;
        $this->releases->prepend($this->unreleased);
        $this->unreleased = Release::make($unreleasedTitle);

        return $this;
    }

    /**
     * Release the unreleased changes as the version of the given tag, dated on the given day.
     *
     * In a changelog that links its versions through link references, the heading links to the version through
     * a new reference. Otherwise, it links to the release page inline.
     */
    public function cutVersion(string $tag, string $releaseLink, string $date): self
    {
        if (! $this->linksVersionsThroughReferences()) {
            return $this->cutRelease("[$tag]($releaseLink) - $date");
        }

        $label = $this->versionLabel($tag);

        $this->linkReferences->addRelease(label: $label, tag: $tag, releaseLink: $releaseLink);

        return $this->cutRelease("[$label] - $date");
    }

    /**
     * Determine if the changelog links its version headings through link references.
     *
     * Before the first release, only an unreleased reference shows this.
     */
    protected function linksVersionsThroughReferences(): bool
    {
        $latest = $this->releases->first();
        if (! $latest) {
            return $this->linkReferences->hasUnreleased();
        }

        return ! $latest->hasInlineLink() && ! $this->linkReferences->isEmpty();
    }

    /**
     * Get the version of the given tag, written the way the latest release's heading writes its version.
     */
    protected function versionLabel(string $tag): string
    {
        $latest = $this->releases->first();
        if (! $latest) {
            return $tag;
        }

        $version = ltrim($tag, 'vV');

        return $latest->hasVersionPrefix() ? "v$version" : $version;
    }

    public function __toString()
    {
        $built = '# '.$this->title."\n\n";

        if ($this->description) {
            $built .= $this->description."\n\n";
        }

        $built .= rtrim($this->unreleased)."\n\n\n";

        if (! $this->releases->isEmpty()) {
            $built .= $this->releases
                ->map(fn (Release $release) => (string) $release)
                ->implode("\n");
        }

        $built = rtrim($built, "\n")."\n";

        if (! $this->linkReferences->isEmpty()) {
            $built .= "\n".$this->linkReferences."\n";
        }

        return $built;
    }

    public function unreleased(): Release
    {
        return $this->unreleased;
    }
}
