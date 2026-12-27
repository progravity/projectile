<?php

namespace App\Mcp\Tools;

use App\Actions\Epics\AddMilestone;
use App\Actions\Epics\ChangeEpicStatus;
use App\Actions\Epics\RemoveMilestone;
use App\Actions\Epics\UpdateEpic;
use App\Actions\Epics\UpdateMilestone;
use App\Enums\EpicStatus;
use App\Mcp\Input;
use App\Mcp\Refusal;
use App\Models\Epic;
use App\Models\Milestone;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('update_epic')]
#[Title('Update epic')]
#[Description('Change an epic, its status or its milestones. Send only what changes.')]
class UpdateEpicTool extends ProjectileTool
{
    public function __construct(
        private UpdateEpic $updateEpic,
        private ChangeEpicStatus $changeStatus,
        private AddMilestone $addMilestone,
        private UpdateMilestone $updateMilestone,
        private RemoveMilestone $removeMilestone,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'epic' => $schema->string()->description('Such as CB/online-booking')->required(),
            'name' => $schema->string()->description('A new name gives it a new slug'),
            'summary' => $schema->string()->description('One line'),
            'status' => $schema->string()->enum(EpicStatus::class),
            'outcome' => $schema->string()->description('Markdown. A written part is replaced whole. Use edit_text for a piece of one')->nullable(),
            'done_means' => $schema->string()->description('What done means, in Markdown')->nullable(),
            'not_included' => $schema->string()->description('What is not part of it, in Markdown')->nullable(),
            'after_run' => $schema->string()->description('What comes after the run, in Markdown')->nullable(),
            'repository' => $schema->string()->nullable(),
            'branch' => $schema->string()->nullable(),
            'commit_message_form' => $schema->string()->nullable(),
            'time_cap_hours' => $schema->integer()->nullable(),

            'add_milestones' => $schema->array()->items($schema->string())->description('Names'),
            'rename_milestones' => $schema->array()->items($schema->object(['id' => $schema->string()->required(), 'name' => $schema->string()->required()])),
            'describe_milestones' => $schema->array()->items($schema->object(['id' => $schema->string()->required(), 'description' => $schema->string()->required()]))->description('In Markdown. An empty one is removed'),
            'remove_milestones' => $schema->array()->items($schema->string())->description('Milestone IDs. Their issues stay'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $epic = $this->epic($input->string('epic'));
        $before = $epic->reference();
        $this->updateEpic->handle($epic, $input->only(
            'name', 'summary', 'outcome', 'done_means', 'not_included', 'after_run', 'repository', 'branch', 'commit_message_form', 'time_cap_hours',
        ));

        if ($input->has('status')) {
            $this->changeStatus->handle($epic, EpicStatus::from($input->string('status')));
        }

        foreach ($input->strings('remove_milestones') as $id) {
            $this->removeMilestone->handle($this->milestone($epic, $id));
        }

        foreach ($input->renames('rename_milestones') as $id => $name) {
            $this->updateMilestone->handle($this->milestone($epic, $id), ['name' => $name]);
        }

        foreach ($input->objects('describe_milestones') as $described) {
            $this->updateMilestone->handle($this->milestone($epic, $described['id']), Arr::only($described, 'description'));
        }

        foreach ($input->strings('add_milestones') as $name) {
            $this->addMilestone->handle($epic, ['name' => $name]);
        }

        $now = $epic->reference();

        return $this->changed($now === $before ? $now : "{$before}, now {$now}");
    }

    private function milestone(Epic $epic, string $publicId): Milestone
    {
        return $epic->milestones()->where('public_id', $publicId)->first()
            ?? throw new Refusal("{$epic->reference()} has no milestone {$publicId}. get_epic lists its milestones.");
    }
}
