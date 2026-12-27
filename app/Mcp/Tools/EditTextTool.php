<?php

namespace App\Mcp\Tools;

use App\Actions\Documents\UpdateDocument;
use App\Actions\Epics\UpdateEpic;
use App\Actions\Issues\UpdateIssue;
use App\Actions\Projects\UpdateProject;
use App\Mcp\Input;
use App\Mcp\Refusal;
use App\Models\Document;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('edit_text')]
#[Title('Edit text')]
#[Description('Change part of a long text without resending the rest: replace an exact passage, insert after one, or append.')]
class EditTextTool extends ProjectileTool
{
    private const array PARTS = [
        Issue::class => ['description', 'agent_notes'],
        Epic::class => ['outcome', 'done_means', 'not_included', 'after_run'],
        Project::class => ['description'],
        Document::class => ['body'],
    ];

    public function __construct(
        private UpdateIssue $updateIssue,
        private UpdateEpic $updateEpic,
        private UpdateProject $updateProject,
        private UpdateDocument $updateDocument,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'on' => $schema->string()->description('An issue (CB-24), epic (CB/online-booking), project (CB) or document ID')->required(),
            'part' => $schema->string()->enum(['description', 'agent_notes', 'outcome', 'done_means', 'not_included', 'after_run', 'body'])->required(),
            'action' => $schema->string()->enum(['replace', 'insert_after', 'append'])->required(),
            'passage' => $schema->string()->description('For replace and insert_after. Exact text that occurs once'),
            'text' => $schema->string()->description('Appended text starts a new paragraph. Empty with replace deletes the passage')->required(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $part = $input->string('part');
        $record = $this->record($input->string('on'));
        $parts = self::PARTS[$record::class];

        if (! in_array($part, $parts, true)) {
            throw new Refusal("{$input->string('on')} has no {$part}. It has: ".implode(', ', $parts).'.');
        }

        // Read it again under a lock, so another edit made meanwhile is not lost.
        $record = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->sole();
        $text = $record->getAttribute($part);
        $edited = [$part => $this->edit(is_string($text) ? $text : '', $input)];

        match (true) {
            $record instanceof Issue => $this->updateIssue->handle($record, $edited),
            $record instanceof Epic => $this->updateEpic->handle($record, $edited),
            $record instanceof Project => $this->updateProject->handle($record, $edited),
            default => $this->updateDocument->handle($record, $edited),
        };

        return $this->changed($input->string('on'));
    }

    private function record(string $on): Issue|Epic|Project|Document
    {
        return match (true) {
            str_contains($on, '/') => $this->epic($on),
            str_starts_with(trim($on), 'project_') => $this->project($on),
            str_contains($on, '-'), str_starts_with(trim($on), 'issue_') => $this->issue($on),
            str_contains($on, '_') => $this->document($on),
            default => $this->project($on),
        };
    }

    private function edit(string $current, Input $input): string
    {
        $text = $input->string('text');
        $passage = $input->string('passage');

        if ($input->string('action') === 'append') {
            if ($passage !== '') {
                throw new Refusal('append takes no passage. Use insert_after to add text after one.');
            }

            return trim($current) === '' ? $text : rtrim($current)."\n\n{$text}";
        }

        $found = $passage === '' ? 0 : substr_count($current, $passage);

        if ($found !== 1) {
            throw new Refusal(match (true) {
                $passage === '' => 'Give the passage, copied exactly.',
                $found === 0 => 'That passage is not in the text. Read it again and copy the passage exactly.',
                default => "That passage occurs {$found} times. Give a longer one that occurs once.",
            });
        }

        return Str::replaceFirst($passage, $input->string('action') === 'replace' ? $text : $passage.$text, $current);
    }
}
