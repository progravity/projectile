<?php

namespace App\Mcp\Tools;

use App\Actions\Issues\CreateIssue;
use App\Enums\StatusKind;
use App\Mcp\Input;
use App\Mcp\IssueFacts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('create_issue')]
#[Title('Create issue')]
#[Description('Create an issue. It starts in the backlog unless given a status.')]
class CreateIssueTool extends ProjectileTool
{
    public function __construct(
        private CreateIssue $createIssue,
        private IssueFacts $setFacts,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB')->required(),
            'title' => $schema->string()->required(),
            'description' => $schema->string()->description('Markdown'),
            'agent_notes' => $schema->string()->description('Markdown'),
            'status' => $schema->string()->enum(StatusKind::class),
            'labels' => $schema->array()->items($schema->string())->description('Label IDs'),
            'domain' => $schema->string()->description('Domain ID'),
            'ready' => $schema->boolean()->description('Ready for Claude Code'),
            'epic' => $schema->string()->description('Such as CB/online-booking. Joins the end of its run order'),
            'milestone' => $schema->string()->description('Milestone ID in its epic'),
            'needs' => $schema->array()->items($schema->string())->description('Issues that must be finished first, such as CB-3'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issue = $this->createIssue->handle(
            $this->project($input->string('project')),
            $this->integration(),
            $input->only('title', 'description', 'agent_notes'),
        );
        $this->setFacts->apply($issue, $input, $input->has('epic') ? $this->epic($input->string('epic')) : null);

        return "Created {$issue->identifier()}: {$issue->title}.";
    }
}
