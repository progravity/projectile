<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_document')]
#[Title('Get document')]
#[Description('One document in full.')]
#[IsReadOnly]
class GetDocumentTool extends ProjectileTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('Document ID')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $document = $this->document($input->string('document'));

        return [
            'id' => $document->public_id,
            'title' => $document->title,
            'project' => $document->project?->prefix,
            'featured' => $document->is_featured ?: null,
            'author' => $document->byline(),
            'updated_at' => $document->updated_at->toIso8601String(),
            'body' => $document->body,
        ];
    }
}
