<?php

namespace ClaudioDekker\ChangelogUpdater;

class ChangelogSectionComparator
{
    private const ORDER = [
        'Added' => 0,
        'Changed' => 1,
        'Deprecated' => 2,
        'Removed' => 3,
        'Fixed' => 4,
        'Security' => 5,
    ];

    public static function compare(string $a, string $b): int
    {
        $aIndex = self::ORDER[$a] ?? false;
        $bIndex = self::ORDER[$b] ?? false;

        if ($aIndex === false && $bIndex === false) {
            return $a <=> $b;
        }

        if ($aIndex === false) {
            return 1;
        }

        if ($bIndex === false) {
            return -1;
        }

        return $aIndex <=> $bIndex;
    }
}
