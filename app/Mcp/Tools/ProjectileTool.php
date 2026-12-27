<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Mcp\Refusal;
use App\Models\Account;
use App\Models\Document;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Integration;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use App\Models\RunEntry;
use App\Support\CurrentAuthor;
use App\Support\RecordedChanges;
use Illuminate\Contracts\JsonSchema\JsonSchema as Schema;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use ReflectionClass;

/**
 * What every tool shares: it acts as the integration it was called through,
 * does only what that integration's role allows,
 * finds records in that integration's account only, saves all of its changes
 * or none, and turns whatever an action refuses into a reply.
 */
abstract class ProjectileTool extends Tool
{
    /**
     * Whether a Builder may use the tool. One that only reads is open to every
     * role, and any other is kept from a Builder unless it says otherwise.
     */
    protected const bool FOR_BUILDERS = false;

    /**
     * Where to find what an action would not accept.
     */
    private const array HINTS = [
        'labels' => 'get_account lists the labels.',
        'domain' => 'get_project lists the domains.',
        'milestone' => 'get_epic lists the milestones.',
        'position' => 'get_epic shows the run order.',
    ];

    private Integration $integration;

    /**
     * Do what the tool does. Text is sent as it is, and anything else as JSON
     * without its empty fields.
     *
     * @return string|array<string, mixed>
     */
    abstract protected function reply(Input $input): string|array;

    /**
     * @return array<string, mixed>
     */
    public function schema(Schema $schema): array
    {
        return [];
    }

    final public function handle(Request $request, CurrentAuthor $author, RecordedChanges $changes): Response
    {
        $integration = $author->integration();

        if ($integration === null) {
            return Response::error('This connection belongs to no integration. Remove it and connect again.');
        }

        $this->integration = $integration;

        try {
            if (! static::FOR_BUILDERS && ! $this->onlyReads()) {
                $this->refuseBuilder("using {$this->name()}");
            }

            $input = Input::check($request->all(), JsonSchema::object($this->schema(...))->toArray());

            $reply = DB::transaction(function () use ($input, $changes): string|array {
                $changes->take();

                return $this->reply($input);
            }, attempts: 3);
        } catch (Refusal $refusal) {
            return Response::error($refusal->getMessage());
        } catch (ValidationException $exception) {
            return Response::error($this->explain($exception));
        }

        return Response::text(is_string($reply) ? $reply : (string) json_encode(
            $this->withoutEmpty($reply),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ));
    }

    protected function account(): Account
    {
        return $this->integration->account ?? throw new Refusal('The account is gone.');
    }

    protected function integration(): Integration
    {
        return $this->integration;
    }

    /**
     * A project by its prefix or its public ID.
     */
    protected function project(string $identifier): Project
    {
        return $this->account()->projects()->identifiedBy(trim($identifier))->first()
            ?? throw new Refusal("There is no project {$identifier}. list_projects shows the prefixes.");
    }

    /**
     * An issue by its identifier or its public ID.
     */
    protected function issue(string $identifier): Issue
    {
        return $this->account()->issues()->identifiedBy(trim($identifier))->first()
            ?? throw new Refusal("There is no issue {$identifier}. Name an issue like CB-24, or find it with list_issues.");
    }

    /**
     * An epic by its project's prefix and its slug, such as CB/online-booking.
     */
    protected function epic(string $reference): Epic
    {
        [$prefix, $slug] = array_pad(explode('/', trim($reference), 2), 2, '');

        return $this->account()->epics()
            ->where('slug', $slug)
            ->whereHas('project', fn ($project) => $project->where('prefix', Str::upper($prefix)))
            ->first() ?? throw new Refusal("There is no epic {$reference}. Name an epic like CB/online-booking. get_project lists a project's epics.");
    }

    protected function document(string $publicId): Document
    {
        return $this->account()->documents()->where('public_id', trim($publicId))->first()
            ?? throw new Refusal("There is no document {$publicId}. list_documents shows their IDs.");
    }

    protected function run(string $publicId): Run
    {
        return $this->account()->runs()->where('public_id', trim($publicId))->first()
            ?? throw new Refusal("There is no run {$publicId}. get_epic, and get_issue with runs, show the IDs of runs.");
    }

    /**
     * A run to change. A Builder may change only its own.
     */
    protected function runToChange(string $publicId): Run
    {
        $run = $this->run($publicId);

        if ($run->author?->is($this->integration) === true) {
            app(CurrentAuthor::class)->workIn($run);
        } else {
            $this->refuseBuilder('changing a run another author started');
        }

        return $run;
    }

    protected function followUp(string $publicId): FollowUp
    {
        return $this->account()->followUps()->where('public_id', trim($publicId))->first()
            ?? throw new Refusal("There is no follow-up {$publicId}. list_follow_ups shows their IDs.");
    }

    /**
     * Turn down what a Builder may not do. Every other role may go on.
     */
    protected function refuseBuilder(string $doing): void
    {
        if ($this->integration->isBuilder()) {
            throw new Refusal("Your role, {$this->integration->role->label()}, does not allow {$doing}. Ask the planner to do it.");
        }
    }

    private function onlyReads(): bool
    {
        return (new ReflectionClass($this))->getAttributes(IsReadOnly::class) !== [];
    }

    protected function runEntry(Run $run, string $identifier): RunEntry
    {
        return $run->entries()->whereHas('issue', fn ($issue) => $issue->identifiedBy(trim($identifier)))->first()
            ?? throw new Refusal("This run has no entry for {$identifier}. Start one with start_entry.");
    }

    /**
     * What changed, as the history says it, in one line.
     */
    protected function changed(string $subject): string
    {
        $changes = array_map(fn (string $change): string => Str::limit($change, 200), app(RecordedChanges::class)->take());

        return $changes === [] ? "{$subject}: nothing changed." : "{$subject}: ".implode('; ', $changes).'.';
    }

    private function explain(ValidationException $exception): string
    {
        $errors = $exception->errors();

        return implode(' ', [...Arr::flatten($errors), ...array_values(array_intersect_key(self::HINTS, $errors))]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function withoutEmpty(array $data): array
    {
        $kept = array_filter(
            array_map(fn (mixed $value): mixed => is_array($value) ? $this->withoutEmpty($value) : $value, $data),
            fn (mixed $value): bool => $value !== null && $value !== [],
        );

        return array_is_list($data) ? array_values($kept) : $kept;
    }
}
