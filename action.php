<?php

require __DIR__.'/vendor/autoload.php';

if (count($argv) < 5) {
    echo 'Usage: php action.php <changelog-contents> <section> <entry-title> [entry-link] [entry-position]';
    exit(1);
}

$file = $argv[1];
$section = $argv[2];
$title = $argv[3];
$link = ! empty($argv[4]) ? $argv[4] : null;
$position = ($argv[5] ?? '') !== '' ? $argv[5] : 'bottom';

if (! in_array($position, ['bottom', 'top'], true)) {
    echo "Unknown entry position [$position]. Use [top] or [bottom].";
    exit(1);
}

if (! file_exists($file)) {
    echo 'Provided changelog is empty';
    exit(1);
}

$changelog = \ClaudioDekker\ChangelogUpdater\ChangelogParser::parse(file_get_contents($file));
$unreleasedSection = $changelog->unreleased()->section($section);

if ($position === 'top') {
    $unreleasedSection->prependEntry($title, $link);
} else {
    $unreleasedSection->addEntry($title, $link);
}

file_put_contents($file, (string) $changelog);
exit(0);
