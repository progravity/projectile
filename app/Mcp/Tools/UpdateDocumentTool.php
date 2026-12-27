<?php

namespace App\Mcp\Tools;

use App\Actions\Documents\UpdateDocument;
use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('update_document')]
#[Title('Update document')]
#[Description('Change a document\'s title, or replace its whole body. Use edit_text for a part.')]
class UpdateDocumentTool extends ProjectileTool
{
    public function __construct(
        private UpdateDocument $updateDocument,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('Document ID')->required(),
            'title' => $schema->string(),
            'body' => $schema->string()->description('Markdown. Replaces all of it')->nullable(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $document = $this->document($input->string('document'));
        $this->updateDocument->handle($document, $input->only('title', 'body'));

        return $this->changed($document->public_id);
    }
}
