<?php

namespace App\Mcp\Tools;

use App\Actions\Issues\UpdateIssue;
use App\Mcp\Input;
use App\Mcp\Refusal;
use App\Models\Issue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('add_agent_note')]
#[Title('Add agent note')]
#[Description('Add one line to an issue\'s agent notes, as a list item.')]
class AddAgentNoteTool extends ProjectileTool
{
    public function __construct(
        private UpdateIssue $updateIssue,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'issue' => $schema->string()->description('Such as CB-24')->required(),
            'note' => $schema->string()->description('One line')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issue = $this->issue($input->string('issue'));
        $note = trim($input->string('note'));

        if ($note === '' || preg_match('/\R/u', $note) === 1) {
            throw new Refusal('The note must be one line. Use edit_text to add more to agent_notes.');
        }

        $issue = Issue::query()->whereKey($issue->id)->lockForUpdate()->sole();
        $notes = rtrim((string) $issue->agent_notes);
        $line = str_starts_with($note, '- ') ? $note : "- {$note}";
        $this->updateIssue->handle($issue, ['agent_notes' => $notes === '' ? $line : "{$notes}\n{$line}"]);

        return "{$issue->identifier()}: added a line to the agent notes.";
    }
}
