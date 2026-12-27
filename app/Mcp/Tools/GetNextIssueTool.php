<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_next_issue')]
#[Title('Get next issue')]
#[Description('The next issue in an epic\'s run order, or why there is none.')]
#[IsReadOnly]
class GetNextIssueTool extends ProjectileTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'epic' => $schema->string()->description('Such as CB/online-booking')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $epic = $this->epic($input->string('epic'));
        $issue = $epic->nextIssue();

        if ($issue === null) {
            return "None. {$epic->whyNoneIsNext()}";
        }

        $row = $epic->runOrder->firstOrFail('issue_id', $issue->id);

        return [
            'issue' => $issue->identifier(),
            'title' => $issue->title,
            'position' => $row->position,
            'delivers' => $row->delivers,
        ];
    }
}
