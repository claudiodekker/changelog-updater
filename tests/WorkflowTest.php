<?php

namespace ClaudioDekker\ChangelogUpdater\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class WorkflowTest extends TestCase
{
    #[Test]
    #[DataProvider('releaseTriggers')]
    public function it_runs_when_a_release_is_published_and_when_a_pre_release_becomes_a_full_release(string $file, int $triggers): void
    {
        $workflow = file_get_contents(__DIR__.'/../'.$file);

        preg_match_all('/^  release:\n    types:((?: \[[^\]\n]*\])|(?:\n      - \w+)+)$/m', $workflow, $matches);

        $types = array_map(function (string $list) {
            preg_match_all('/\w+/', $list, $names);

            return $names[0];
        }, $matches[1]);

        $this->assertSame(array_fill(0, $triggers, ['published', 'released']), $types);
    }

    /**
     * Get the files that hold a changelog workflow, with how many release triggers each shows.
     */
    public static function releaseTriggers(): array
    {
        return [
            'the README' => ['README.md', 2],
            'the required check example' => ['examples/required-check.yml', 1],
            'this repository' => ['.github/workflows/changelog.yml', 1],
        ];
    }

    #[Test]
    #[DataProvider('workflows')]
    public function it_runs_once_at_a_time_for_the_same_release_and_never_holds_up_other_events(string $file): void
    {
        $workflow = file_get_contents(__DIR__.'/../'.$file);

        $this->assertStringContainsString(
            "\n\nconcurrency:\n  group: changelog-\${{ github.event.release.tag_name || github.run_id }}\n\njobs:\n",
            $workflow,
        );
    }

    /**
     * Get the files that hold a complete changelog workflow.
     */
    public static function workflows(): array
    {
        return [
            'the README' => ['README.md'],
            'the required check example' => ['examples/required-check.yml'],
            'this repository' => ['.github/workflows/changelog.yml'],
        ];
    }
}
