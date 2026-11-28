<?php

require __DIR__.'/vendor/autoload.php';

use ClaudioDekker\ChangelogUpdater\Changelog;
use ClaudioDekker\ChangelogUpdater\ChangelogParser;
use ClaudioDekker\ChangelogUpdater\SectionLabels;
use PharIo\Version\InvalidVersionException;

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

    $position = input('ENTRY_POSITION') ?? 'bottom';

    if (! in_array($position, ['bottom', 'top'], true)) {
        finish("Unknown entry position [$position]. Use [top] or [bottom].", 1);
    }

    $title = input('ENTRY_TEXT') ?? $pullRequest['title'] ?? null;

    if (! $title) {
        finish('There is no entry to add. Run the action on a pull request, or set [entry-text].', 1);
    }

    $sectionName = input('SECTION') ?? sectionForLabels($pullRequest['labels'] ?? []);

    if (! $sectionName) {
        finish('No label on the pull request maps to a changelog section, so the changelog is left alone.', 0);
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
 * Move the changelog's unreleased changes under a heading for the published release.
 *
 * @param  array{tag_name: string, html_url: string, prerelease: bool}  $release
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

    $link = input('RELEASE_LINK') ?? $release['html_url'];

    $date = gmdate('Y-m-d');

    $changelog->cutRelease("[$version]($link) - $date");
}

/**
 * Get the changelog section of the first pull request label that maps to one.
 *
 * @param  list<array{name: string}>  $labels
 */
function sectionForLabels(array $labels): ?string
{
    $map = input('LABELS');

    try {
        $sectionLabels = $map ? SectionLabels::parse($map) : SectionLabels::default();
    } catch (InvalidArgumentException $exception) {
        finish($exception->getMessage(), 1);
    }

    $labelNames = array_column($labels, 'name');

    return $sectionLabels->sectionFor($labelNames);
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
} else {
    addEntry($changelog, $event['pull_request'] ?? null);
}

file_put_contents($file, (string) $changelog);
