<?php

namespace ClaudioDekker\ChangelogUpdater;

use Illuminate\Support\Str;

class ConventionalTitle
{
    /**
     * The changelog section of each type, or null for a type that gets no entry unless the change is breaking.
     *
     * @var array<string, string|null>
     */
    protected const SECTIONS = [
        'build' => null,
        'chore' => null,
        'ci' => null,
        'docs' => null,
        'feat' => 'Added',
        'fix' => 'Fixed',
        'perf' => 'Changed',
        'refactor' => 'Changed',
        'revert' => 'Changed',
        'style' => null,
        'test' => null,
    ];

    /**
     * The type of change, in lowercase.
     */
    protected string $type;

    /**
     * The description of the change, without the prefix.
     */
    protected string $description;

    /**
     * Whether the title marks the change as breaking.
     */
    protected bool $breaking;

    /**
     * Create a title of the given type and description.
     */
    protected function __construct(string $type, string $description, bool $breaking)
    {
        $this->type = $type;
        $this->description = $description;
        $this->breaking = $breaking;
    }

    /**
     * Read a "type(scope)!: description" title, or get null when it is not in that form or its type is unknown.
     */
    public static function parse(string $title): ?static
    {
        if (! preg_match('/^(?<type>\w+)(\([^()]+\))?(?<breaking>!?): +(?<description>\S.*)$/', trim($title), $matches)) {
            return null;
        }

        $type = Str::lower($matches['type']);

        if (! array_key_exists($type, static::SECTIONS)) {
            return null;
        }

        return new static($type, $matches['description'], $matches['breaking'] === '!');
    }

    /**
     * Get the types a title may start with.
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return array_keys(static::SECTIONS);
    }

    /**
     * Get the changelog section of the title's type, or null when the type gets no entry.
     *
     * A breaking change always gets an entry, under Changed when its type would otherwise get none.
     */
    public function section(): ?string
    {
        $section = static::SECTIONS[$this->type];

        if (! $section && $this->breaking) {
            return 'Changed';
        }

        return $section;
    }

    /**
     * Get the description, starting with a capital letter unless its second letter is already one, as in "iOS".
     */
    public function description(): string
    {
        if (Str::isMatch('/^.\p{Lu}/u', $this->description)) {
            return $this->description;
        }

        return Str::ucfirst($this->description);
    }

    /**
     * Get the text of the changelog entry, marked when the change is breaking.
     */
    public function entry(): string
    {
        if ($this->breaking) {
            return '**Breaking:** '.$this->description();
        }

        return $this->description();
    }
}
