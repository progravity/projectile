<?php

namespace App\Actions\Linear;

use App\Enums\IntegrationRole;
use App\Models\Account;
use App\Models\Change;
use App\Models\Comment;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Label;
use App\Models\Milestone;
use App\Models\Project;
use App\Support\Linear\LinearImportPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes a planned import, all of it or nothing.
 *
 * @phpstan-import-type PlannedProject from LinearImportPlan
 * @phpstan-import-type PlannedEpic from LinearImportPlan
 */
class WriteLinearImport
{
    private const string AUTHOR = 'Linear import';

    private Account $account;

    private Integration $author;

    /** @var array<string, int> By name in lower case. */
    private array $labelIds;

    /** @var array<string, int> By kind. */
    private array $statusIds;

    public function handle(Account $account, LinearImportPlan $plan): void
    {
        $this->account = $account;

        // Without events, since each thing gets one line of history that says it was imported.
        DB::transaction(fn () => Model::withoutEvents(function () use ($plan): void {
            $this->author = $this->author();
            $this->statusIds = $this->account->statuses()->get()->mapWithKeys(fn ($status): array => [$status->kind->value => $status->id])->all();

            foreach ($plan->labels as $attributes) {
                $this->create(new Label, $attributes, $this->account, __('imported the label “:name” from Linear', ['name' => $attributes['name']]));
            }

            $this->labelIds = $this->account->labels()->get()->mapWithKeys(fn (Label $label): array => [Str::lower($label->name) => $label->id])->all();

            foreach ($plan->projects as $project) {
                $this->writeProject($project);
            }

            foreach ($plan->documents as $attributes) {
                $this->writeDocument($attributes);
            }
        }));
    }

    private function author(): Integration
    {
        $author = $this->account->integrations()->where('name', self::AUTHOR)->first();

        if ($author === null) {
            $author = new Integration(['name' => self::AUTHOR, 'role' => IntegrationRole::Builder, 'is_active' => false]);
            $author->account()->associate($this->account);
            $author->save();
            Change::record($author, __('added the integration for the import from Linear, switched off'), $author);
        } elseif ($author->is_active) {
            $author->update(['is_active' => false]);
            Change::record($author, __('switched it off'), $author);
        }

        return $author;
    }

    /**
     * @param  PlannedProject  $planned
     */
    private function writeProject(array $planned): void
    {
        $project = $this->create(new Project, $planned['attributes'], null, __('imported the project from Linear'));
        $domainIds = [];
        $issues = [];

        foreach ($planned['domains'] as $name => $attributes) {
            $domainIds[$name] = $this->create(
                new Domain, ['project_id' => $project->id, ...$attributes], $project,
                __('imported the domain “:name” from Linear', ['name' => $attributes['name']]),
            )->id;
        }

        foreach ($planned['issues'] as $id => $issue) {
            $issues[$id] = $this->create(new Issue, [
                'project_id' => $project->id,
                'status_id' => $this->statusIds[$issue['kind']->value],
                'domain_id' => $issue['domain'] === null ? null : $domainIds[$issue['domain']],
                ...$this->byline(),
                ...$issue['attributes'],
            ], null, __('imported the issue from Linear'));
        }

        foreach ($planned['issues'] as $id => $issue) {
            $this->link('issue_label', $issues[$id], 'label_id', array_map(fn (string $name): int => $this->labelIds[$name], $issue['labels']));
            $this->link('issue_need', $issues[$id], 'needed_issue_id', array_map(fn (string $needed): int => $issues[$needed]->id, $issue['needs']));
        }

        foreach ($planned['comments'] as ['issue' => $id, 'attributes' => $attributes]) {
            $this->create(
                new Comment, ['issue_id' => $issues[$id]->id, ...$this->byline(), ...$attributes], $issues[$id],
                __('imported a comment from Linear'),
            );
        }

        foreach ($planned['epics'] as $epic) {
            $this->writeEpic($project, $epic, $issues);
        }

        foreach ($planned['documents'] as $attributes) {
            $this->writeDocument(['project_id' => $project->id, ...$attributes]);
        }
    }

    /**
     * @param  PlannedEpic  $planned
     * @param  array<string, Issue>  $issues
     */
    private function writeEpic(Project $project, array $planned, array $issues): void
    {
        $epic = $this->create(
            new Epic, ['project_id' => $project->id, ...$this->byline(), ...$planned['attributes']], null,
            __('imported the epic from Linear'),
        );
        $milestoneIds = [];

        foreach ($planned['milestones'] as $id => $attributes) {
            $milestoneIds[$id] = $this->create(
                new Milestone, ['epic_id' => $epic->id, ...$attributes], $epic,
                __('imported the milestone “:name” from Linear', ['name' => $attributes['name']]),
            )->id;
        }

        foreach ($planned['rows'] as $row) {
            (new EpicIssue)->forceFill([
                'account_id' => $this->account->id,
                'epic_id' => $epic->id,
                'issue_id' => $issues[$row['issue']]->id,
                'milestone_id' => $row['milestone'] === null ? null : $milestoneIds[$row['milestone']],
                'position' => $row['position'],
                'delivers' => $row['delivers'],
                'left_out_reason' => $row['left_out_reason'],
            ])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function writeDocument(array $attributes): void
    {
        $this->create(new Document, [...$this->byline(), ...$attributes], null, __('imported the document from Linear'));
    }

    /**
     * Save a new record of the account, with one line of history.
     *
     * @template TModel of Model
     *
     * @param  TModel  $model
     * @param  array<string, mixed>  $attributes
     * @param  Model|null  $subject  Whose history it is in, if not its own.
     * @return TModel
     */
    private function create(Model $model, array $attributes, ?Model $subject, string $what): Model
    {
        $model->forceFill(['account_id' => $this->account->id, ...$attributes])->save();
        Change::record($subject ?? $model, $what, $this->author);

        return $model;
    }

    /**
     * @param  list<int>  $ids
     */
    private function link(string $table, Issue $issue, string $column, array $ids): void
    {
        DB::table($table)->insert(array_map(
            fn (int $id): array => ['account_id' => $issue->account_id, 'issue_id' => $issue->id, $column => $id], $ids,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function byline(): array
    {
        return ['author_type' => $this->author->getMorphClass(), 'author_id' => $this->author->id, 'author_model' => null];
    }
}
