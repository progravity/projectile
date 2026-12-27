<?php

namespace App\Mcp\Tools;

use App\Models\FollowUp;
use App\Models\RunEntry;

trait DescribesRecords
{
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

    /**
     * @return array<string, mixed>
     */
    protected function followUpFacts(FollowUp $followUp): array
    {
        return [
            'id' => $followUp->public_id,
            'text' => $followUp->text,
            'author' => $followUp->byline(),
            'run' => $followUp->run?->public_id,
            'issue' => $followUp->issue?->identifier(),
        ];
    }
}
