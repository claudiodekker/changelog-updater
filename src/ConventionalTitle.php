<?php

namespace ClaudioDekker\ChangelogUpdater;

use Illuminate\Support\Str;

class ConventionalTitle
{
    /**
     * The changelog section of each type, or null for a type that gets no entry.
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
        'perf' => 'Optimized',
        'refactor' => 'Optimized',
        'revert' => 'Reverted',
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
     * Create a title of the given type and description.
     */
    protected function __construct(string $type, string $description)
    {
        $this->type = $type;
        $this->description = $description;
    }

    /**
     * Read a "type(scope)!: description" title, or get null when it is not in that form or its type is unknown.
     */
    public static function parse(string $title): ?static
    {
        if (! preg_match('/^(?<type>\w+)(\([^()]+\))?!?: +(?<description>\S.*)$/', trim($title), $matches)) {
            return null;
        }

        $type = Str::lower($matches['type']);

        if (! array_key_exists($type, static::SECTIONS)) {
            return null;
        }

        return new static($type, $matches['description']);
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
     */
    public function section(): ?string
    {
        return static::SECTIONS[$this->type];
    }

    /**
     * Get the description, starting with a capital letter.
     */
    public function description(): string
    {
        return Str::ucfirst($this->description);
    }
}
