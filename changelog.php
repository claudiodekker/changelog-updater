<?php

require __DIR__.'/vendor/autoload.php';

use ClaudioDekker\ChangelogUpdater\Changelog;
use ClaudioDekker\ChangelogUpdater\ChangelogParser;
use ClaudioDekker\ChangelogUpdater\ConventionalTitle;
use ClaudioDekker\ChangelogUpdater\SectionLabels;
use PharIo\Version\InvalidVersionException;

/**
 * The label that keeps a pull request out of the changelog.
 */
const SKIP_LABEL = 'skip-changelog';

/**
 * Get the value of an action input, or null when it was left empty.
 */
function input(string $name): ?string
{
    $value = getenv('INPUT_'.$name);

    return $value === false || $value === '' ? null : $value;
}

/**
 * Stop the action with the given message and exit code.
 */
function finish(string $message, int $exitCode): never
{
    echo $message;
    exit($exitCode);
}

/**
 * Add the entry of a merged pull request, or of the inputs, to the changelog's unreleased changes.
 *
 * @param  array<string, mixed>|null  $pullRequest
 */
function addEntry(Changelog $changelog, ?array $pullRequest): void
{
    if ($pullRequest && ! $pullRequest['merged']) {
        finish('The pull request was closed without being merged, so the changelog is left alone.', 0);
    }

    if (isSkipped($pullRequest)) {
        finish('The pull request has the ['.SKIP_LABEL.'] label, so the changelog is left alone.', 0);
    }

    $position = input('ENTRY_POSITION') ?? 'bottom';

    if (! in_array($position, ['bottom', 'top'], true)) {
        finish("Unknown entry position [$position]. Use [top] or [bottom].", 1);
    }

    $pullRequestTitle = $pullRequest['title'] ?? null;
    $conventionalTitle = $pullRequestTitle ? ConventionalTitle::parse($pullRequestTitle) : null;
    $title = input('ENTRY_TEXT') ?? $conventionalTitle?->entry() ?? $pullRequestTitle;

    if (! $title) {
        finish('There is no entry to add. Run the action on a pull request, or set [entry-text].', 1);
    }

    $sectionName = input('SECTION')
        ?? sectionLabels()->sectionFor(labelNames($pullRequest))
        ?? $conventionalTitle?->section();

    if (! $sectionName) {
        finish('Neither a label nor the title of the pull request maps to a changelog section, so the changelog is left alone.', 0);
    }

    $link = input('ENTRY_LINK') ?? $pullRequest['html_url'] ?? null;
    $section = $changelog->unreleased()->section($sectionName);

    if ($position === 'top') {
        $section->prependEntry($title, $link);
    } else {
        $section->addEntry($title, $link);
    }
}

/**
 * Pass an open pull request whose labels or title decide its place in the changelog, and fail it otherwise.
 *
 * @param  array<string, mixed>  $pullRequest
 */
function checkPullRequest(array $pullRequest): never
{
    if (isSkipped($pullRequest)) {
        finish('The pull request has the ['.SKIP_LABEL.'] label, so it is left out of the changelog.', 0);
    }

    $sectionLabels = sectionLabels();

    if ($sectionLabels->sectionFor(labelNames($pullRequest))) {
        finish('A label on the pull request maps to a changelog section.', 0);
    }

    if (ConventionalTitle::parse($pullRequest['title'])) {
        finish('The title of the pull request decides its changelog section.', 0);
    }

    $labels = implode(', ', [...$sectionLabels->labels(), SKIP_LABEL]);
    $types = implode(', ', ConventionalTitle::types());

    finish("Neither a label nor the title of the pull request maps to a changelog section. Add one of the labels [$labels], or start the title with one of the types [$types], as in [feat: add dark mode].", 1);
}

/**
 * Move the changelog's unreleased changes under a heading for the published release, dated the day it was published.
 *
 * @param  array{tag_name: string, html_url: string, prerelease: bool, published_at?: string|null}  $release
 */
function cutRelease(Changelog $changelog, array $release): void
{
    $version = $release['tag_name'];

    if ($release['prerelease'] && input('PRERELEASES') !== 'true') {
        finish("Release [$version] is a pre-release, so the changelog is left alone.", 0);
    }

    try {
        $isReleased = $changelog->hasRelease($version);
    } catch (InvalidVersionException) {
        finish("Release [$version] is not a version.", 1);
    }

    if ($isReleased) {
        finish("The changelog already holds release [$version], so it is left alone.", 0);
    }

    if ($changelog->isLowerThanLatestRelease($version)) {
        finish("Release [$version] is lower than the latest release in the changelog, so the changelog is left alone.", 0);
    }

    $link = input('RELEASE_LINK') ?? $release['html_url'];

    $publishedAt = new DateTimeImmutable($release['published_at'] ?? 'now');
    $date = $publishedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');

    $changelog->cutVersion(tag: $version, releaseLink: $link, date: $date);
}

/**
 * Get the map of labels to changelog sections, from the inputs or the default.
 */
function sectionLabels(): SectionLabels
{
    $map = input('LABELS');

    try {
        return $map ? SectionLabels::parse($map) : SectionLabels::default();
    } catch (InvalidArgumentException $exception) {
        finish($exception->getMessage(), 1);
    }
}

/**
 * Determine if the pull request has the label that keeps it out of the changelog.
 *
 * @param  array<string, mixed>|null  $pullRequest
 */
function isSkipped(?array $pullRequest): bool
{
    $labelNames = array_map(strtolower(...), labelNames($pullRequest));

    return in_array(SKIP_LABEL, $labelNames, true);
}

/**
 * Get the names of the pull request's labels.
 *
 * @param  array<string, mixed>|null  $pullRequest
 * @return list<string>
 */
function labelNames(?array $pullRequest): array
{
    return array_column($pullRequest['labels'] ?? [], 'name');
}

$file = input('FILE') ?? './CHANGELOG.md';

if (! file_exists($file)) {
    finish("Changelog [$file] does not exist.", 1);
}

$eventPath = getenv('GITHUB_EVENT_PATH');
$eventJson = $eventPath ? file_get_contents($eventPath) : '{}';
$event = json_decode($eventJson, true, flags: JSON_THROW_ON_ERROR);

$contents = file_get_contents($file);
$changelog = ChangelogParser::parse($contents);

if (isset($event['release'])) {
    cutRelease($changelog, $event['release']);
} elseif (($event['pull_request']['state'] ?? null) === 'open') {
    checkPullRequest($event['pull_request']);
} elseif (isset($event['pull_request']) && $event['action'] !== 'closed') {
    finish('The pull request was already closed, so the changelog is left alone.', 0);
} else {
    addEntry($changelog, $event['pull_request'] ?? null);
}

file_put_contents($file, (string) $changelog);
