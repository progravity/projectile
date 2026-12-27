<?php

namespace App\Support\Linear;

/**
 * Everything an import would write, and what is wrong with it. Attributes are
 * by column. Things refer to each other by their IDs in Linear, and to labels
 * and domains by their names in lower case.
 *
 * @phpstan-type Attributes array<string, mixed>
 * @phpstan-type PlannedIssue array{attributes: Attributes, kind: \App\Enums\StatusKind, domain: string|null, labels: list<string>, needs: list<string>}
 * @phpstan-type PlannedRow array{issue: string, milestone: string|null, position: int|null, delivers: string|null, left_out_reason: string|null}
 * @phpstan-type PlannedEpic array{attributes: Attributes, milestones: array<string, Attributes>, rows: list<PlannedRow>}
 * @phpstan-type PlannedProject array{attributes: Attributes, domains: array<string, Attributes>, issues: array<string, PlannedIssue>, epics: array<string, PlannedEpic>, comments: list<array{issue: string, attributes: Attributes}>, documents: list<Attributes>}
 */
class LinearImportPlan
{
    /** @var array<string, PlannedProject> By the prefix of the project. */
    public array $projects = [];

    /** @var array<string, Attributes> Labels the account does not have yet. */
    public array $labels = [];

    /** @var list<Attributes> Documents of the whole account. */
    public array $documents = [];

    /** @var list<string> Projects left alone, and why. */
    public array $skipped = [];

    /** @var list<string> Rows the database would refuse. */
    public array $errors = [];

    /** @var array<string, list<string>> Things to know, by what they are about. */
    public array $notes = [];

    public function note(string $about, string $what): void
    {
        $this->notes[$about][] = $what;
    }

    /**
     * How many of each thing would be written, by project.
     *
     * @return list<array<string, int|string>>
     */
    public function counts(): array
    {
        $counts = [];

        foreach ($this->projects as $prefix => $project) {
            $counts[] = [
                'Team' => "{$project['attributes']['name']} ({$prefix})",
                'Projects' => 1,
                'Epics' => count($project['epics']),
                'Issues' => count($project['issues']),
                'Comments' => count($project['comments']),
                'Milestones' => array_sum(array_map(fn (array $epic): int => count($epic['milestones']), $project['epics'])),
                'Documents' => count($project['documents']),
                'Domains' => count($project['domains']),
            ];
        }

        return $counts;
    }
}
