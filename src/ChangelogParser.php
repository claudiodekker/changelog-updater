<?php

namespace ClaudioDekker\ChangelogUpdater;

use ClaudioDekker\ChangelogUpdater\Components\Anchor;
use ClaudioDekker\ChangelogUpdater\Components\Entry;
use ClaudioDekker\ChangelogUpdater\Components\LinkReferences;
use ClaudioDekker\ChangelogUpdater\Components\Release;
use ClaudioDekker\ChangelogUpdater\Components\Section;
use Illuminate\Support\Str;
use RuntimeException;

class ChangelogParser
{
    /**
     * The changelog's lines that are left to parse.
     *
     * @var list<string>
     */
    protected array $lines;

    /**
     * Create a parser for the given changelog contents, from their first line that is not blank and without a byte order mark.
     */
    public function __construct(string $content)
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $content = preg_replace('/^\s*\n/', '', $content);

        $this->lines = trim($content) === '' ? [] : explode("\n", $content);
    }

    public static function parse(string $contents): Changelog
    {
        return (new static($contents))->process();
    }

    /**
     * Take the next chunk of lines, up to a line that starts with the given prefix, off the buffer.
     *
     * The chunk starts at its first line that is not blank, and is empty when only blank lines remain.
     */
    protected function extract(array &$buffer, string $until): array
    {
        $startOffset = null;
        $endOffset = count($buffer);

        foreach ($buffer as $key => $line) {
            if ($startOffset === null && trim($line) === '') {
                continue;
            }

            $startOffset ??= $key;

            if ($key > 0 && Str::startsWith($line, $until)) {
                $endOffset = $key;

                break;
            }
        }

        $lines = array_splice($buffer, 0, $endOffset);

        return array_slice($lines, $startOffset ?? $endOffset);
    }

    public function process(): Changelog
    {
        $linkReferences = $this->parseLinkReferences();

        [$title, $description] = $this->parseChangelogHeader();

        $changelog = Changelog::make($title, $description)->setLinkReferences($linkReferences);

        if ($unreleased = $this->parseRelease()) {
            Str::startsWith(Str::lower($unreleased->title), ['unreleased', '[unreleased'])
                ? $changelog->setUnreleased($unreleased)
                : $changelog->addRelease($unreleased);
        }

        while ($release = $this->parseRelease()) {
            $changelog->addRelease($release);
        }

        return $changelog;
    }

    /**
     * Take the link reference definitions that end the changelog off its lines.
     */
    protected function parseLinkReferences(): LinkReferences
    {
        $references = [];

        while ($this->lines !== []) {
            $line = trim(end($this->lines));
            if ($line === '') {
                array_pop($this->lines);

                continue;
            }

            if (! preg_match('/^\[([^\]]+)\]:\s*(.+)$/', $line, $reference)) {
                break;
            }

            array_pop($this->lines);
            $references = [$reference[1] => $reference[2]] + $references;
        }

        return LinkReferences::make($references);
    }

    /**
     * Take the title and description off the lines before the changelog's first release.
     *
     * The title is null when those lines open without one, and both are null when there are no such lines.
     *
     * @return array{0: ?string, 1: ?string}
     */
    protected function parseChangelogHeader(): array
    {
        if ($this->lines === [] || Str::startsWith($this->lines[0], '## ')) {
            return [null, null];
        }

        $chunk = $this->extract($this->lines, '## ');

        $title = $this->parseTitle($chunk);
        $description = $this->toParagraph($chunk);

        if ($this->isOutdatedDefaultDescription($description)) {
            return [$title, null];
        }

        return [$title, $description];
    }

    /**
     * Determine if the description is word for word a default description from an earlier version, so it takes the current default.
     */
    protected function isOutdatedDefaultDescription(string $description): bool
    {
        return $description === "All notable changes to this project will be documented in this file.\n\n".
            "The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),\n".
            'and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).';
    }

    /**
     * Take the title, written as "# Title" or underlined with equals signs, off the start of the header's lines.
     */
    protected function parseTitle(array &$header): ?string
    {
        if (Str::startsWith($header[0], '# ')) {
            return Str::after(array_shift($header), '# ');
        }

        if (preg_match('/^ {0,3}=+[ \t]*$/', $header[1] ?? '')) {
            [$title] = array_splice($header, 0, 2);

            return trim($title);
        }

        return null;
    }

    protected function parseRelease(): ?Release
    {
        if (! $chunk = $this->extract($this->lines, '## ')) {
            return null;
        }

        if (! Str::startsWith($chunk[0], '## ')) {
            throw new RuntimeException('Invalid changelog format. Expected a release header, but got: '.$chunk[0]);
        }

        $release = Release::make(Str::after(array_shift($chunk), '## '));
        $release->setDescription($this->toParagraph($this->extract($chunk, '### ')));

        while ($section = $this->parseSection($chunk)) {
            $release->addSection($section);
        }

        return $release;
    }

    protected function parseSection(array &$buffer): ?Section
    {
        if (! $chunk = $this->extract($buffer, '### ')) {
            return null;
        }

        if (! Str::startsWith($chunk[0], '### ')) {
            throw new RuntimeException('Invalid changelog format. Expected a release category, but got: '.$chunk[0]);
        }

        $section = Section::make(Str::after(array_shift($chunk), '### '));
        $chunk = explode("\n", trim($this->toParagraph($chunk)));

        while ($entry = $this->parseEntry($chunk)) {
            $section->addEntry($entry);
        }

        return $section;
    }

    protected function parseEntry(array &$buffer): ?Entry
    {
        if (! $chunk = $this->extract($buffer, '- ')) {
            return null;
        }

        if (! Str::startsWith($chunk[0], '- ')) {
            throw new RuntimeException('Invalid changelog format. Expected an entry, but got: '.$chunk[0]);
        }

        $entry = $this->toParagraph($chunk);
        $anchor = null;

        preg_match('/\(\[([^\]]*)\]\(([^)\s]*)\)\)$/', $entry, $link);
        if ($link) {
            $entry = Str::beforeLast($entry, $link[0]);
            $anchor = Anchor::make($link[2], $link[1]);
        }

        return Entry::make(trim(Str::after($entry, '- ')), $anchor);
    }

    protected function toParagraph(array $chunk): string
    {
        return trim(implode("\n", $chunk));
    }
}
