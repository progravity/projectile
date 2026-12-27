<?php

namespace App\Mcp\Tools;

use App\Actions\Issues\AddComment;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('add_comment')]
#[Title('Add comment')]
#[Description('Add a comment to an issue.')]
class AddCommentTool extends ProjectileTool
{
    protected const bool FOR_BUILDERS = true;

    public function __construct(
        private AddComment $addComment,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'issue' => $schema->string()->description('Such as CB-24')->required(),
            'body' => $schema->string()->description('Markdown')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $issue = $this->issue($input->string('issue'));
        $this->addComment->handle($issue, $this->integration(), $input->only('body'));

        return $this->changed($issue->identifier());
    }
}
