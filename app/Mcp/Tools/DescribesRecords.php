<?php

namespace App\Mcp\Tools;

use App\Contracts\Author;
use App\Models\RunEntry;

trait DescribesRecords
{
    protected function nameOf(mixed $author): ?string
    {
        return $author instanceof Author ? $author->authorName() : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function entryFacts(RunEntry $entry): array
    {
        return [
            'outcome' => $entry->outcome?->value,
            ...$entry->only([
                'commit', 'checks_passed', 'question', 'note', 'deviations', 'noticed', 'deploy_notes', 'draft_copy',
            ]),
        ];
    }
}
