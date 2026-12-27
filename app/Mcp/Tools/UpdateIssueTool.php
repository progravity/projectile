<?php

namespace App\Mcp\Tools;

use App\Actions\Issues\UpdateIssue;
use App\Enums\StatusKind;
use App\Mcp\Input;
use App\Mcp\IssueFacts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('update_issue')]
#[Title('Update issue')]
#[Description('Change an issue. Send only what changes. Add or remove single labels and needs with add_labels, remove_labels, add_needs and remove_needs; the others stay.')]
class UpdateIssueTool extends ProjectileTool
{
    public function __construct(
        private UpdateIssue $updateIssue,
        private IssueFacts $setFacts,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'issue' => $schema->string()->description('Such as CB-24')->required(),
            'title' => $schema->string(),
            'description' => $schema->string()->description('Replaces all of it. Use edit_text for a part')->nullable(),
            'status' => $schema->string()->enum(StatusKind::class),
            'labels' => $schema->array()->items($schema->string())->description('Label IDs. Replaces all of them'),
            'add_labels' => $schema->array()->items($schema->string())->description('Label IDs. Each replaces the one from its group'),
            'remove_labels' => $schema->array()->items($schema->string())->description('Label IDs'),
            'domain' => $schema->string()->description('Domain ID. Null for none')->nullable(),
            'ready' => $schema->boolean()->description('Ready for Claude Code. Its description then needs every heading get_account lists'),
            'epic' => $schema->string()->description('Such as CB/online-booking. Joins the end of its run order. Null takes it out of its epic')->nullable(),
            'milestone' => $schema->string()->description('Milestone ID in its epic. Null for none')->nullable(),
            'needs' => $schema->array()->items($schema->string())->description('Issues that must be finished first, such as CB-3. Replaces all of them'),
            'add_needs' => $schema->array()->items($schema->string())->description('Issues, such as CB-3'),
            'remove_needs' => $schema->array()->items($schema->string())->description('Issues, such as CB-3'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issue = $this->issue($input->string('issue'));
        $this->updateIssue->handle($issue, $input->only('title', 'description'));

        foreach ($input->strings('remove_needs') as $identifier) {
            $this->issue($identifier); // Refuses one that does not exist, rather than ignore a typo.
        }

        $epic = $input->optionalString('epic');
        $this->setFacts->apply($issue, $input, $epic === null ? null : $this->epic($epic));

        return $this->changed($issue->identifier());
    }
}
