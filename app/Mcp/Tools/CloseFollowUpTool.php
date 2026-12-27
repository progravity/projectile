<?php

namespace App\Mcp\Tools;

use App\Actions\FollowUps\CloseFollowUp;
use App\Actions\FollowUps\TurnFollowUpIntoIssue;
use App\Mcp\Input;
use App\Mcp\Refusal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('close_follow_up')]
#[Title('Close follow-up')]
#[Description('Close a follow-up as handled, or by turning it into an issue in the backlog.')]
class CloseFollowUpTool extends ProjectileTool
{
    public function __construct(
        private CloseFollowUp $closeFollowUp,
        private TurnFollowUpIntoIssue $turnIntoIssue,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'follow_up' => $schema->string()->description('Follow-up ID')->required(),
            'as' => $schema->string()->enum(['handled', 'issue'])->required(),
            'title' => $schema->string()->description('For issue. The follow-up\'s first line unless given'),
            'description' => $schema->string()->description('For issue, in Markdown. The follow-up\'s text unless given'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $followUp = $this->followUp($input->string('follow_up'));
        $issueInput = $input->only('title', 'description');

        if ($input->string('as') === 'issue') {
            $issue = $this->turnIntoIssue->handle($followUp, $this->integration(), $issueInput);

            return "Closed {$followUp->public_id}. It is now {$issue->identifier()}: {$issue->title}.";
        }

        if ($issueInput !== []) {
            throw new Refusal('handled takes no title or description. Close it as issue to file one.');
        }

        $this->closeFollowUp->handle($followUp);

        return "Closed {$followUp->public_id} as handled.";
    }
}
