<?php

namespace App\Mcp\Tools;

use App\Actions\Documents\CreateDocument;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('create_document')]
#[Title('Create document')]
#[Description('Create a document in a project, or for the whole account.')]
class CreateDocumentTool extends ProjectileTool
{
    public function __construct(
        private CreateDocument $createDocument,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'body' => $schema->string()->description('Markdown'),
            'project' => $schema->string()->description('Prefix, such as CB. Leave out for the whole account'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $document = $this->createDocument->handle(
            $input->has('project') ? $this->project($input->string('project')) : $this->account(),
            $this->integration(),
            $input->only('title', 'body'),
        );

        return "Created the document {$document->public_id}: {$document->title}.";
    }
}
