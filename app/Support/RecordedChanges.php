<?php

namespace App\Support;

use Illuminate\Container\Attributes\Scoped;

/**
 * What has been changed so far, in words, so a tool can answer with exactly
 * what the history says.
 */
#[Scoped]
class RecordedChanges
{
    /** @var list<string> */
    private array $changes = [];

    public function add(string $what): void
    {
        $this->changes[] = $what;
    }

    /**
     * What was changed since this was last asked.
     *
     * @return list<string>
     */
    public function take(): array
    {
        [$changes, $this->changes] = [$this->changes, []];

        return $changes;
    }
}
