<?php

namespace App\Mcp\Tools;

use App\Mcp\Input;
use App\Models\Document;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_documents')]
#[Title('List documents')]
#[Description('Documents by title: every one, one project\'s, or only those of the whole account.')]
#[IsReadOnly]
class ListDocumentsTool extends ProjectileTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Prefix, such as CB'),
            'account_only' => $schema->boolean()->description('Only documents that belong to no project'),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $documents = $this->account()->documents()
            ->select(['id', 'public_id', 'project_id', 'title'])->with('project:id,prefix')
            ->when($input->has('project'), fn (Builder $query) => $query->whereBelongsTo($this->project($input->string('project'))))
            ->when($input->boolean('account_only'), fn (Builder $query) => $query->whereNull('project_id'))
            ->orderBy('title')->get();

        return ['documents' => $documents->map(fn (Document $document): array => [
            'id' => $document->public_id, 'title' => $document->title, 'project' => $document->project?->prefix,
        ])->all()];
    }
}
