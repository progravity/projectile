<?php

namespace App\Actions\Linear;

use App\Enums\EpicHealth;
use App\Enums\EpicStatus;
use App\Enums\StatusKind;
use App\Models\Account;
use App\Support\Linear\EpicDescription;
use App\Support\Linear\LinearException;
use App\Support\Linear\LinearImportPlan;
use App\Support\Linear\LinearText;
use App\Support\Markdown;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Works out what importing a Linear workspace would write. It writes nothing.
 *
 * @phpstan-import-type Attributes from LinearImportPlan
 * @phpstan-import-type PlannedIssue from LinearImportPlan
 * @phpstan-import-type PlannedRow from LinearImportPlan
 *
 * @phpstan-type Item array<string, mixed>
 */
class PlanLinearImport
{
    private const string READY_LABEL = 'claude code';

    private const string DOMAIN_GROUP = 'domain';

    private const array DOCUMENTS_LEFT_BEHIND = ['issue template', 'epic template', 'follow-ups'];

    /**
     * The longest Markdown text the pages and tools can save again.
     */
    private const int MARKDOWN_MAX = 100_000;

    private LinearImportPlan $plan;

    private Account $account;

    /** @var list<string> The IDs of every team in Linear, imported or not. */
    private array $teamIds;

    /** @var array<string, Item> The teams to import, by ID. */
    private array $teams;

    /** @var array<string, Item> Every issue that is not in the trash, by ID. */
    private array $issues;

    /** @var array<string, Item> Every project that is not in the trash, by ID. */
    private array $epics;

    /** @var array<string, Item> */
    private array $labels;

    /** @var array<string, string|null> The group of each label there is or will be, by name in lower case. */
    private array $labelGroups;

    /**
     * @param  array<string, list<Item>>  $workspace  What LinearApi read.
     * @param  list<string>  $only  The keys of the teams to import, or none for all of them.
     */
    public function handle(Account $account, array $workspace, array $only = []): LinearImportPlan
    {
        $this->plan = new LinearImportPlan;
        $this->account = $account;
        $this->labels = array_column($workspace['issueLabels'], null, 'id');
        $this->labelGroups = $account->labels()->get()->mapWithKeys(fn ($label): array => [Str::lower($label->name) => $label->group])->all();
        $this->issues = $this->withoutTrash($workspace['issues']);
        $this->epics = $this->withoutTrash($workspace['projects']);
        $this->teamIds = array_column($workspace['teams'], 'id');
        $this->chooseTeams($this->only($workspace['teams'], $only));

        if ($this->teams === []) {
            return $this->plan;
        }

        $this->checkStatuses();

        foreach ($this->teams as $team) {
            $this->planProject($team);
        }

        $this->planLabels();
        $this->planIssues();
        $this->planNeeds($workspace['issueRelations']);
        $this->planComments($workspace['comments']);
        $this->planEpics($workspace['projectMilestones']);
        $this->planRunReports($workspace['projectUpdates']);
        $this->planDocuments($workspace['documents']);
        $this->findGaps($workspace['issues']);

        foreach ($workspace['attachments'] as $attachment) {
            $this->noteUpload($this->issues[$attachment['issue']['id'] ?? ''] ?? null, __('as an attachment'));
        }

        return $this->plan;
    }

    /**
     * @param  list<Item>  $teams
     * @param  list<string>  $keys
     * @return list<Item>
     */
    private function only(array $teams, array $keys): array
    {
        $unknown = array_diff($keys, array_column($teams, 'key'));

        if ($unknown !== []) {
            throw new LinearException(__('Linear has no team :unknown. It has: :keys.', [
                'unknown' => implode(', ', $unknown), 'keys' => implode(', ', array_column($teams, 'key')),
            ]));
        }

        return $keys === [] ? $teams : array_values(array_filter($teams, fn (array $team): bool => in_array($team['key'], $keys, true)));
    }

    /**
     * Leave out each team whose project there already is.
     *
     * @param  list<Item>  $teams
     */
    private function chooseTeams(array $teams): void
    {
        $this->teams = [];
        $projects = $this->account->projects()->get();

        foreach ($teams as $team) {
            $project = $projects->first(fn ($project): bool => $project->prefix === $team['key'] || $project->imported_from === "linear:team:{$team['id']}");

            if ($project === null) {
                $this->teams[$team['id']] = $team;

                continue;
            }

            if ($project->imported_from !== "linear:team:{$team['id']}") {
                $this->plan->skipped[] = __(':key: the project :name already exists, so nothing of its team in Linear is imported.', ['key' => $team['key'], 'name' => $project->name]);

                continue;
            }

            $issues = array_filter($this->issues, fn (array $issue): bool => $issue['team']['id'] === $team['id']);
            $new = count($issues) - $project->issues()->whereNotNull('imported_from')->count();
            $this->plan->skipped[] = $new > 0
                ? trans_choice(':key: already imported. Linear has :count issue added since, which is not copied.|:key: already imported. Linear has :count issues added since, which are not copied.', $new, ['key' => $team['key']])
                : __(':key: already imported.', ['key' => $team['key']]);
        }
    }

    private function checkStatuses(): void
    {
        $kinds = $this->account->statuses()->get()->pluck('kind');

        foreach (StatusKind::cases() as $kind) {
            if (! $kinds->contains($kind)) {
                $this->plan->errors[] = __('The account has no status of the kind :kind.', ['kind' => $kind->value]);
            }
        }
    }

    /**
     * @param  Item  $team
     */
    private function planProject(array $team): void
    {
        $prefix = $team['key'];

        if (preg_match('/\A[A-Z]{2,5}\z/', $prefix) !== 1) {
            $this->plan->errors[] = __('Team :name: its key :key must be 2 to 5 capital letters to be a prefix.', ['name' => $team['name'], 'key' => $prefix]);
        }

        $this->plan->projects[$prefix] = [
            'attributes' => [
                'name' => $this->fit("Team {$prefix}", 'name', $team['name'], 255),
                'prefix' => $prefix,
                ...$this->origin('team', $team),
            ],
            'domains' => [], 'issues' => [], 'epics' => [], 'comments' => [], 'documents' => [],
        ];
    }

    /**
     * Every label of the workspace and of the teams becomes a label or, in the
     * group Domain, a domain. One of a name there already is stands for both.
     * One used only by teams that are not imported stays out.
     */
    private function planLabels(): void
    {
        $used = [];
        $usedElsewhere = [];

        foreach ($this->issues as $issue) {
            foreach ($issue['labels']['nodes'] as ['id' => $id]) {
                if (isset($this->teams[$issue['team']['id']])) {
                    $used[$id][$issue['team']['id']] = true;
                } else {
                    $usedElsewhere[$id] = true;
                }
            }
        }

        foreach ($this->labels as $id => $label) {
            $teamId = $label['team']['id'] ?? null;
            $isCurrent = $label['archivedAt'] === null && ($teamId === null ? ! isset($usedElsewhere[$id]) : isset($this->teams[$teamId]));

            if ($label['isGroup'] || (! $isCurrent && ! isset($used[$id])) || $this->isReadyLabel($label)) {
                continue;
            }

            if ($this->isDomain($label)) {
                $teamIds = array_keys($used[$id] ?? []);

                foreach (array_unique([...$teamIds, ...($isCurrent && $teamId !== null ? [$teamId] : [])]) as $domainTeamId) {
                    $this->planDomain($label, $domainTeamId);
                }

                continue;
            }

            $name = Str::lower($label['name']);

            if (! array_key_exists($name, $this->labelGroups)) {
                $this->labelGroups[$name] = $label['parent']['name'] ?? null;
                $this->plan->labels[$name] = [
                    'name' => $this->fit("Label {$label['name']}", 'name', $label['name'], 50),
                    'group' => $this->fit("Label {$label['name']}", 'group', $this->labelGroups[$name], 50),
                    ...$this->origin('label', $label),
                ];
            }
        }
    }

    /**
     * @param  Item  $label
     */
    private function planDomain(array $label, string $teamId): void
    {
        $prefix = $this->teams[$teamId]['key'];

        $this->plan->projects[$prefix]['domains'][Str::lower($label['name'])] ??= [
            'name' => $this->fit("Domain {$label['name']} of {$prefix}", 'name', $label['name'], 50),
            ...$this->origin('label', $label),
            // A label of the whole workspace can become a domain of several projects.
            'imported_from' => "linear:label:{$label['id']}".(($label['team']['id'] ?? null) === $teamId ? '' : ":{$teamId}"),
        ];
    }

    private function planIssues(): void
    {
        $headings = $this->account->issue_headings ?? [];
        $strays = 0;

        foreach (collect($this->issues)->sortBy('number') as $id => $issue) {
            $prefix = $this->prefixOf($issue);

            if ($prefix === null) {
                $strays += in_array($issue['team']['id'], $this->teamIds, true) ? 0 : 1;

                continue;
            }

            $identifier = $issue['identifier'];
            [$description, $notes] = LinearText::splitAgentNotes(LinearText::plain($issue['description']));
            $labels = $this->labelsOf($issue);
            $isReady = $labels->contains(fn (array $label): bool => $this->isReadyLabel($label));
            $domains = $labels->filter(fn (array $label): bool => $this->isDomain($label))->map(fn (array $label): string => Str::lower($label['name']))->values();
            $names = $labels->reject(fn (array $label): bool => $this->isDomain($label) || $this->isReadyLabel($label))
                ->map(fn (array $label): string => Str::lower($label['name']))->unique()->values();
            $kind = $this->statusKind($issue);

            if ($kind === null) {
                $this->plan->errors[] = __(':issue: the status “:status” is of the type :type, which has no status here.', [
                    'issue' => $identifier, 'status' => $issue['state']['name'], 'type' => $issue['state']['type'],
                ]);

                continue;
            }

            $this->plan->projects[$prefix]['issues'][$id] = [
                'attributes' => [
                    'number' => (int) $issue['number'],
                    'title' => $this->fit($identifier, 'title', $issue['title'], 255, required: true),
                    'description' => $this->markdown($identifier, $description),
                    'agent_notes' => $this->markdown($identifier, $notes),
                    'is_ready' => $isReady,
                    ...$this->origin('issue', $issue),
                ],
                'kind' => $kind,
                'domain' => $domains->first(),
                'labels' => array_values($names->all()),
                'needs' => [],
            ];

            if ($domains->count() > 1) {
                $this->plan->note(__('Issues with several domains, which keep the first'), "{$identifier}: {$domains->implode(', ')}");
            }

            $this->noteGroups($identifier, array_values($names->all()));
            $missing = $isReady ? Markdown::missingHeadings($description, $headings) : [];

            if ($missing !== []) {
                $this->plan->note(__('Ready issues that lack a required heading'), "{$identifier}: ".implode(', ', $missing));
            }

            if (LinearText::hasUpload($issue['description'])) {
                $this->noteUpload($issue, __('in its description'));
            }
        }

        if ($strays > 0) {
            $this->plan->note(__('Not copied'), trans_choice(':count issue of a team this key cannot read|:count issues of teams this key cannot read', $strays));
        }

        foreach ($this->plan->projects as $prefix => $project) {
            $numbers = array_map(fn (array $issue): int => $issue['attributes']['number'], $project['issues']);

            foreach (array_unique(array_diff_assoc($numbers, array_unique($numbers))) as $number) {
                $this->plan->errors[] = __('Several issues are numbered :issue.', ['issue' => "{$prefix}-{$number}"]);
            }
        }
    }

    /**
     * A page lets an issue have one label from a group, which Linear may not.
     *
     * @param  list<string>  $names
     */
    private function noteGroups(string $identifier, array $names): void
    {
        foreach (collect($names)->groupBy(fn (string $name): string => Str::lower($this->labelGroups[$name] ?? '')) as $group => $inGroup) {
            if ($group !== '' && $inGroup->count() > 1) {
                $this->plan->note(__('Issues with several labels of one group, all kept'), "{$identifier}: {$inGroup->implode(', ')}");
            }
        }
    }

    /**
     * @param  Item  $issue
     */
    private function statusKind(array $issue): ?StatusKind
    {
        if ($issue['state']['type'] === 'duplicate') {
            $this->plan->note(__('Issues marked as a duplicate, imported as Canceled'), $issue['identifier']);
        }

        return match ($issue['state']['type']) {
            'triage', 'backlog' => StatusKind::Backlog,
            'unstarted' => StatusKind::Todo,
            'started' => Str::lower(trim($issue['state']['name'])) === 'in review' ? StatusKind::InReview : StatusKind::InProgress,
            'completed' => StatusKind::Done,
            'canceled', 'duplicate' => StatusKind::Canceled,
            default => null,
        };
    }

    /**
     * @param  list<Item>  $relations
     */
    private function planNeeds(array $relations): void
    {
        foreach ($relations as $relation) {
            $needed = $this->issues[$relation['issue']['id']] ?? null;
            $issue = $this->issues[$relation['relatedIssue']['id']] ?? null;

            if ($relation['type'] !== 'blocks' || $needed === null || $issue === null || $this->isDeleted($relation, $needed, $issue)) {
                continue;
            }

            $prefix = $this->prefixOf($issue);

            if ($issue['team']['id'] !== $needed['team']['id']) {
                if ($prefix !== null || $this->prefixOf($needed) !== null) {
                    $this->plan->note(__('Needs between projects, not copied'), "{$issue['identifier']} needs {$needed['identifier']}");
                }
            } elseif ($issue['id'] === $needed['id']) {
                $this->plan->errors[] = __(':issue is blocked by itself.', ['issue' => $issue['identifier']]);
            } elseif ($prefix !== null && isset($this->plan->projects[$prefix]['issues'][$issue['id']], $this->plan->projects[$prefix]['issues'][$needed['id']])) {
                $needs = [...$this->plan->projects[$prefix]['issues'][$issue['id']]['needs'], $needed['id']];
                $this->plan->projects[$prefix]['issues'][$issue['id']]['needs'] = array_values(array_unique($needs));
            }
        }

        foreach ($this->plan->projects as $project) {
            $needs = array_map(fn (array $issue): array => $issue['needs'], $project['issues']);

            foreach (array_keys($needs) as $id) {
                if ($this->leadsTo($needs, $id)) {
                    $this->plan->note(__('Issues that need each other in a circle, so none can start'), $this->issues[$id]['identifier']);
                }
            }
        }
    }

    /**
     * Whether following needs from an issue comes back to it.
     *
     * @param  array<string, list<string>>  $needs
     */
    private function leadsTo(array $needs, string $id): bool
    {
        $seen = [];
        $next = $needs[$id];

        while ($next !== []) {
            if (in_array($id, $next, true)) {
                return true;
            }

            $seen = [...$seen, ...$next];
            $next = array_diff(array_merge(...array_map(fn (string $needed): array => $needs[$needed] ?? [], array_values($next))), $seen);
        }

        return false;
    }

    /**
     * @param  list<Item>  $comments
     */
    private function planComments(array $comments): void
    {
        $elsewhere = 0;

        foreach (collect($comments)->sortBy('createdAt') as $comment) {
            $issue = $this->issues[$comment['issue']['id'] ?? ''] ?? null;

            if (($comment['issue'] ?? null) === null) {
                $elsewhere += $comment['archivedAt'] === null ? 1 : 0;
            }

            $prefix = $issue === null ? null : $this->prefixOf($issue);

            if ($issue === null || $prefix === null || $this->isDeleted($comment, $issue)) {
                continue;
            }

            if (LinearText::hasUpload($comment['body'])) {
                $this->noteUpload($issue, __('in a comment'));
            }

            $body = $this->markdown("A comment on {$issue['identifier']}", LinearText::plain($comment['body']));

            if ($body === null) {
                $this->plan->note(__('Not copied'), __('An empty comment on :issue', ['issue' => $issue['identifier']]));

                continue;
            }

            $this->plan->projects[$prefix]['comments'][] = [
                'issue' => $issue['id'],
                'attributes' => ['body' => $body, ...$this->origin('comment', $comment)],
            ];
        }

        if ($elsewhere > 0) {
            $this->plan->note(__('Not copied'), trans_choice(':count comment that is not on an issue|:count comments that are not on an issue', $elsewhere));
        }
    }

    /**
     * @param  list<Item>  $milestones
     */
    private function planEpics(array $milestones): void
    {
        foreach (collect($this->epics)->sortBy('createdAt') as $id => $epic) {
            $prefix = $this->prefixOfEpic($epic);
            $ownMilestones = collect($milestones)
                ->filter(fn (array $milestone): bool => $milestone['project']['id'] === $id && ! $this->isDeleted($milestone, $epic))
                ->sortBy('sortOrder');

            if ($prefix === null) {
                continue;
            }

            if ($this->isBacklog($epic)) {
                foreach ($ownMilestones as $milestone) {
                    $this->plan->note(__('Not copied'), __('The milestone “:name” of the project Backlog in :prefix', ['name' => $milestone['name'], 'prefix' => $prefix]));
                }

                continue;
            }

            $this->planEpic($prefix, $epic, $ownMilestones);
        }

        foreach ($this->plan->projects as $prefix => $project) {
            $slugs = array_count_values(array_map(fn (array $epic): string => $epic['attributes']['slug'], $project['epics']));

            foreach (array_filter($slugs, fn (int $count): bool => $count > 1) as $slug => $count) {
                $this->plan->errors[] = __(':count epics would be called :epic. Rename one.', ['count' => $count, 'epic' => "{$prefix}/{$slug}"]);
            }
        }
    }

    /**
     * @param  Item  $epic
     * @param  Collection<int, Item>  $milestones
     */
    private function planEpic(string $prefix, array $epic, Collection $milestones): void
    {
        $where = "Epic {$epic['name']} of {$prefix}";
        $description = new EpicDescription(LinearText::plain($epic['content']));
        $slug = Str::slug($epic['name']);
        $fields = [];

        foreach ($description->fields as $field => $value) {
            $fields[$field] = match ($field) {
                'outcome', 'done_means', 'not_included', 'after_run' => $this->markdown($where, (string) $value),
                'time_cap_hours' => $value,
                default => $this->fit($where, $field, (string) $value, 255),
            };
        }

        if ($slug === '') {
            $this->plan->errors[] = __(':where: its name needs at least one letter or number.', ['where' => $where]);
        }

        if (trim($epic['content'] ?? '') === '') {
            $this->plan->note(__('Epics whose description did not parse'), __(':where: it has no description', ['where' => $where]));
        } elseif (! $description->followsTemplate) {
            $this->plan->note(__('Epics whose description did not parse'), __(':where: it has none of the template’s sections, so all of it is in the outcome', ['where' => $where]));
        }

        foreach ($description->unused as $text) {
            $this->plan->note(__('Text of an epic with no field of its own, added to the end of its outcome'), "{$where}: “".Str::limit(Str::squish($text), 100).'”');
        }

        if (LinearText::hasUpload($epic['content'])) {
            $this->plan->note(__('Images and files not copied'), __(':where: in its description', ['where' => $where]));
        }

        $names = [];
        $planned = [];

        foreach ($milestones as $milestone) {
            $name = $this->fit($where, 'milestone', $milestone['name'], 100, required: true);

            if (in_array(Str::lower((string) $name), $names, true)) {
                $this->plan->errors[] = __(':where: it has two milestones named “:name”.', ['where' => $where, 'name' => $name]);
            }

            if (LinearText::hasUpload($milestone['description'])) {
                $this->plan->note(__('Images and files not copied'), __(':where: in the description of the milestone “:name”', ['where' => $where, 'name' => $name]));
            }

            $names[] = Str::lower((string) $name);
            $planned[$milestone['id']] = [
                'name' => $name,
                'description' => $this->markdown("{$where}, {$name}", LinearText::plain($milestone['description'])),
                ...$this->origin('milestone', $milestone),
            ];
        }

        $this->plan->projects[$prefix]['epics'][$epic['id']] = [
            'attributes' => [
                'name' => $this->fit($where, 'name', $epic['name'], 100),
                'slug' => $slug,
                // An epic needs a summary, which a project in Linear may lack.
                'summary' => $this->fit($where, 'summary', Str::squish($epic['description'] ?? '') ?: $epic['name'], 255),
                'status' => $this->epicStatus($where, $epic),
                ...$fields,
                ...$this->origin('project', $epic),
            ],
            'milestones' => $planned,
            'rows' => $this->rows($where, $prefix, $epic, $description, $planned),
        ];
    }

    /**
     * @param  Item  $epic
     */
    private function epicStatus(string $where, array $epic): ?EpicStatus
    {
        $status = match ($epic['status']['type']) {
            'backlog', 'planned', 'paused' => EpicStatus::Planned,
            'started' => EpicStatus::InProgress,
            'completed' => EpicStatus::Completed,
            'canceled' => EpicStatus::Canceled,
            default => null,
        };

        if ($epic['status']['type'] === 'paused') {
            $this->plan->note(__('Paused epics, imported as Planned'), $where);
        }

        if ($status === null) {
            $this->plan->errors[] = __(':where: its status “:status” is of the type :type, which has no status here.', [
                'where' => $where, 'status' => $epic['status']['name'], 'type' => $epic['status']['type'],
            ]);
        }

        return $status;
    }

    /**
     * The epic's issues: its run order, and after it those left out of the run.
     *
     * @param  Item  $epic
     * @param  array<string, Attributes>  $milestones
     * @return list<PlannedRow>
     */
    private function rows(string $where, string $prefix, array $epic, EpicDescription $description, array $milestones): array
    {
        $members = [];

        foreach (collect($this->issues)->sortBy('number') as $id => $issue) {
            if (($issue['project']['id'] ?? null) !== $epic['id']) {
                continue;
            }

            if ($this->prefixOf($issue) === $prefix) {
                $members[$issue['identifier']] = $id;
            } else {
                $this->plan->note(__('Issues in an epic of another project, imported with no epic'), "{$issue['identifier']}: {$where}");
            }
        }

        $hasRunOrder = $description->runOrder !== [];
        $order = [];
        $leftOut = [];

        foreach ($description->runOrder as $row) {
            foreach ($this->issuesNamed($where, __('Run order rows that name an issue the epic does not have'), $row['issue'], $members) as $identifier) {
                if (isset($order[$identifier])) {
                    $this->plan->note(__('Issues named twice in an epic, where the first counts'), "{$where}: {$identifier}");
                }

                $order[$identifier] ??= $row['text'];
            }
        }

        foreach ($description->leftOut as $row) {
            foreach ($this->issuesNamed($where, __('Rows left out of the run that name an issue the epic does not have'), $row['issue'], $members) as $identifier) {
                if (isset($order[$identifier]) || isset($leftOut[$identifier])) {
                    $this->plan->note(__('Issues named twice in an epic, where the first counts'), "{$where}: {$identifier}");
                } else {
                    $leftOut[$identifier] = $row['text'] === '' ? __('No reason was given in Linear.') : $row['text'];
                }
            }
        }

        if ($description->followsTemplate && ! $hasRunOrder) {
            $this->plan->note(__('Epics whose description did not parse'), __(':where: it has no run order table, so its issues are in the run order by number', ['where' => $where]));
        }

        foreach (array_keys(array_diff_key($members, $order, $leftOut)) as $identifier) {
            if ($hasRunOrder) {
                $leftOut[$identifier] = __('Not in the run order in Linear.');
                $this->plan->note(__('Issues of an epic that neither of its tables names, left out of the run'), "{$where}: {$identifier}");
            } else {
                $order[$identifier] = '';
            }
        }

        $this->noteBrokenOrder($where, $prefix, array_map(fn (string $identifier): string => $members[$identifier], array_keys($order)));
        $rows = [];
        $row = function (string $identifier, ?int $position, ?string $delivers, ?string $reason) use ($members, $milestones): array {
            $milestoneId = $this->issues[$members[$identifier]]['projectMilestone']['id'] ?? null;

            return [
                'issue' => $members[$identifier],
                'milestone' => isset($milestones[$milestoneId ?? '']) ? $milestoneId : null,
                'position' => $position, 'delivers' => $delivers, 'left_out_reason' => $reason,
            ];
        };

        foreach ($order as $identifier => $delivers) {
            $rows[] = $row($identifier, count($rows) + 1, $this->fit("{$where}, {$identifier}", 'what it delivers', $delivers, 255), null);
        }

        foreach ($leftOut as $identifier => $reason) {
            $rows[] = $row($identifier, null, null, $this->fit("{$where}, {$identifier}", 'reason', $reason, 255));
        }

        return $rows;
    }

    /**
     * The issues of the epic that a cell of its tables names.
     *
     * @param  array<string, string>  $members
     * @return list<string>
     */
    private function issuesNamed(string $where, string $about, string $cell, array $members): array
    {
        $named = LinearText::identifiers($cell);

        if ($named === []) {
            $this->plan->note($about, __(':where: “:cell” names no issue', ['where' => $where, 'cell' => $cell]));
        }

        foreach (array_diff_key($named, $members) as $identifier => $isWritten) {
            if ($isWritten) {
                $exists = in_array($identifier, array_column($this->issues, 'identifier'), true);
                $this->plan->note($about, "{$where}: {$identifier} ".($exists ? __('is not in this project in Linear') : __('does not exist in Linear')));
            }
        }

        return array_keys(array_intersect_key($named, $members));
    }

    /**
     * @param  list<string>  $order  IDs of issues.
     */
    private function noteBrokenOrder(string $where, string $prefix, array $order): void
    {
        $places = array_flip($order);

        foreach ($order as $id) {
            foreach ($this->plan->projects[$prefix]['issues'][$id]['needs'] ?? [] as $needed) {
                if (isset($places[$needed]) && $places[$needed] > $places[$id]) {
                    $this->plan->note(
                        __('Run orders that put an issue before one it needs'),
                        "{$where}: {$this->issues[$id]['identifier']} needs {$this->issues[$needed]['identifier']}",
                    );
                }
            }
        }
    }

    /**
     * @param  list<Item>  $updates
     */
    private function planRunReports(array $updates): void
    {
        foreach (collect($updates)->sortBy('createdAt')->groupBy(fn (array $update): string => $update['project']['id']) as $id => $reports) {
            $epic = $this->epics[$id] ?? null;
            $prefix = $epic === null ? null : $this->prefixOfEpic($epic);
            $reports = $epic === null ? $reports : $reports->reject(fn (array $update): bool => $this->isDeleted($update, $epic))->values();

            if ($epic === null || $prefix === null || $reports->isEmpty()) {
                continue;
            }

            $where = "Run reports of {$epic['name']} in {$prefix}";

            if ($reports->contains(fn (array $update): bool => LinearText::hasUpload($update['body']))) {
                $this->plan->note(__('Images and files not copied'), $where);
            }

            $body = $reports->map(fn (array $update): string => '## '
                .CarbonImmutable::parse($update['createdAt'])->utc()->format('M j, Y, H:i').' UTC: '
                .(EpicHealth::tryFrom(Str::snake($update['health']))?->label() ?? $update['health'])
                ."\n\n".trim(LinearText::plain($update['body'])))->implode("\n\n");

            $this->plan->projects[$prefix]['documents'][] = [
                'title' => $this->fit($where, 'title', "Run reports from Linear: {$epic['name']}", 255),
                'body' => $this->markdown($where, $body),
                'imported_from' => "linear:project-updates:{$id}",
                'created_at' => $this->time($reports->firstOrFail()['createdAt']),
                'updated_at' => $this->time((string) $reports->max('updatedAt')),
            ];
        }
    }

    /**
     * @param  list<Item>  $documents
     */
    private function planDocuments(array $documents): void
    {
        $imported = $this->account->documents()->whereNotNull('imported_from')->pluck('imported_from');

        foreach (collect($this->withoutTrash($documents))->sortBy('createdAt') as $document) {
            if (in_array(Str::lower(trim($document['title'])), self::DOCUMENTS_LEFT_BEHIND, true)) {
                continue;
            }

            $where = "Document “{$document['title']}”";
            $epic = $this->epics[$document['project']['id'] ?? ''] ?? null;
            $teamId = $document['team']['id']
                ?? ($epic === null ? null : $this->teamOfEpic($epic))
                ?? $this->issues[$document['issue']['id'] ?? '']['team']['id']
                ?? null;

            if (($document['personalUser'] ?? null) !== null) {
                $this->plan->note(__('Not copied'), __(':where, which is private', ['where' => $where]));

                continue;
            }

            if (($teamId !== null && ! isset($this->teams[$teamId])) || $imported->contains("linear:document:{$document['id']}")) {
                continue;
            }

            $planned = [
                'title' => $this->fit($where, 'title', $document['title'], 255, required: true),
                'body' => $this->markdown($where, LinearText::plain($document['content'])),
                ...$this->origin('document', $document),
            ];

            if (LinearText::hasUpload($document['content'])) {
                $this->plan->note(__('Images and files not copied'), $where);
            }

            if ($teamId === null) {
                $this->plan->documents[] = $planned;
                $this->plan->note(__('Documents of no team, imported for the whole account'), $document['title']);
            } else {
                $this->plan->projects[$this->teams[$teamId]['key']]['documents'][] = $planned;
            }
        }
    }

    /**
     * @param  list<Item>  $issues
     */
    private function findGaps(array $issues): void
    {
        foreach ($this->teams as $id => $team) {
            $numbers = collect($issues)->filter(fn (array $issue): bool => $issue['team']['id'] === $id);
            $trashed = $numbers->filter(fn (array $issue): bool => ($issue['trashed'] ?? false) === true)->pluck('number')->sort()->values();
            $missing = collect($numbers->isEmpty() ? [] : range(1, (int) $numbers->max('number')))->diff($numbers->pluck('number'))->values();

            if ($missing->isNotEmpty()) {
                $this->plan->note(__('Gaps in the issue numbers'), __(':prefix has no :numbers', ['prefix' => $team['key'], 'numbers' => $this->ranges($missing)]));
            }

            if ($trashed->isNotEmpty()) {
                $this->plan->note(__('Gaps in the issue numbers'), __(':prefix has :numbers in Linear’s trash', ['prefix' => $team['key'], 'numbers' => $this->ranges($trashed)]));
            }
        }
    }

    /**
     * @param  Collection<int, mixed>  $numbers  In order.
     */
    private function ranges(Collection $numbers): string
    {
        return $numbers->map(fn (mixed $number): int => (int) $number)
            ->chunkWhile(fn (int $number, int $key, Collection $chunk): bool => $number === $chunk->last() + 1)
            ->map(fn (Collection $chunk): string => $chunk->count() === 1 ? (string) $chunk->first() : "{$chunk->first()} to {$chunk->last()}")
            ->implode(', ');
    }

    /**
     * @param  Item|null  $issue
     */
    private function noteUpload(?array $issue, string $place): void
    {
        if ($issue !== null && $this->prefixOf($issue) !== null) {
            $this->plan->note(__('Images and files not copied'), "{$issue['identifier']}: {$place}");
        }
    }

    /**
     * @param  Item  $issue
     * @return Collection<int, Item>
     */
    private function labelsOf(array $issue): Collection
    {
        $labels = [];

        foreach ($issue['labels']['nodes'] as ['id' => $id]) {
            if (isset($this->labels[$id])) {
                $labels[] = $this->labels[$id];
            } else {
                $this->plan->note(__('Labels that could not be read'), "{$issue['identifier']}: {$id}");
            }
        }

        return new Collection($labels);
    }

    /**
     * @param  Item  $label
     */
    private function isDomain(array $label): bool
    {
        return Str::lower($label['parent']['name'] ?? '') === self::DOMAIN_GROUP;
    }

    /**
     * @param  Item  $label
     */
    private function isReadyLabel(array $label): bool
    {
        return ! $this->isDomain($label) && Str::lower($label['name']) === self::READY_LABEL;
    }

    /**
     * @param  Item  $epic
     */
    private function isBacklog(array $epic): bool
    {
        return Str::lower(trim($epic['name'])) === 'backlog';
    }

    /**
     * The prefix of the project an issue is imported into, if it is.
     *
     * @param  Item  $issue
     */
    private function prefixOf(array $issue): ?string
    {
        return $this->teams[$issue['team']['id']]['key'] ?? null;
    }

    /**
     * @param  Item  $epic
     */
    private function prefixOfEpic(array $epic): ?string
    {
        return $this->teams[$this->teamOfEpic($epic) ?? '']['key'] ?? null;
    }

    /**
     * The team of a project in Linear. One shared by several goes to the team
     * with the most of its issues.
     *
     * @param  Item  $epic
     */
    private function teamOfEpic(array $epic): ?string
    {
        $teams = array_column($epic['teams']['nodes'], 'id');

        return collect($teams)->sortByDesc(fn (string $team): int => count($teams) === 1 ? 0 : count(array_filter(
            $this->issues,
            fn (array $issue): bool => $issue['team']['id'] === $team && ($issue['project']['id'] ?? null) === $epic['id'],
        )))->first();
    }

    /**
     * @param  list<Item>  $items
     * @return array<string, Item>
     */
    private function withoutTrash(array $items): array
    {
        return array_column(array_filter($items, fn (array $item): bool => ($item['trashed'] ?? false) !== true), null, 'id');
    }

    /**
     * Whether something was deleted. Linear marks that by archiving it, which
     * it also does along with what the thing belongs to.
     *
     * @param  Item  $item
     * @param  Item  ...$parents
     */
    private function isDeleted(array $item, array ...$parents): bool
    {
        return $item['archivedAt'] !== null && array_filter(array_column($parents, 'archivedAt')) === [];
    }

    /**
     * Where an item came from, and when it was written.
     *
     * @param  Item  $item
     * @return Attributes
     */
    private function origin(string $type, array $item): array
    {
        return [
            'imported_from' => "linear:{$type}:{$item['id']}",
            'created_at' => $this->time($item['createdAt']),
            'updated_at' => $this->time($item['updatedAt']),
        ];
    }

    private function time(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time)->utc();
    }

    /**
     * Text for a column of limited length. The import stops if it is too long.
     */
    private function fit(string $where, string $field, ?string $text, int $length, bool $required = false): ?string
    {
        $text = trim($text ?? '');

        if (mb_strlen($text) > $length) {
            $this->plan->errors[] = __(':where: its :field has :count characters, and :length fit.', [
                'where' => $where, 'field' => str_replace('_', ' ', $field), 'count' => mb_strlen($text), 'length' => $length,
            ]);
        }

        if ($required && $text === '') {
            $this->plan->errors[] = __(':where: its :field is empty.', ['where' => $where, 'field' => $field]);
        }

        return $text === '' ? null : $text;
    }

    private function markdown(string $where, string $text): ?string
    {
        if (mb_strlen($text) > self::MARKDOWN_MAX) {
            $this->plan->note(__('Texts too long to be changed on a page or by a tool'), $where);
        }

        return trim($text) === '' ? null : $text;
    }
}
