<?php

namespace App\Mcp\Tools;

use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\MoveIssueInRunOrder;
use App\Actions\Epics\PutIssueInRunOrder;
use App\Actions\Epics\UpdateRunOrderRow;
use App\Mcp\Input;
use App\Mcp\Refusal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('arrange_epic')]
#[Title('Arrange epic')]
#[Description('Change one issue\'s place in an epic: add it to the end of the run order, move it, leave it out of the run, put it back, or say what it delivers.')]
class ArrangeEpicTool extends ProjectileTool
{
    public function __construct(
        private AddIssueToEpic $addIssue,
        private MoveIssueInRunOrder $moveIssue,
        private LeaveIssueOut $leaveOut,
        private PutIssueInRunOrder $putBack,
        private UpdateRunOrderRow $updateRow,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'epic' => $schema->string()->description('Such as CB/online-booking')->required(),
            'issue' => $schema->string()->description('Such as CB-24')->required(),
            'action' => $schema->string()->enum(['add', 'move', 'leave_out', 'put_back', 'set_delivers'])->required(),
            'position' => $schema->integer()->description('For move, and optional for add and put_back. From 1'),
            'reason' => $schema->string()->description('For leave_out. One line'),
            'delivers' => $schema->string()->description('For set_delivers, and optional for add. One line. Null clears it')->nullable(),
        ];
    }

    protected function reply(Input $input): string|array
    {
        $epic = $this->epic($input->string('epic'));
        $issue = $input->string('issue');
        $action = $input->string('action');
        $this->checkFits($action, $input);

        match ($action) {
            'add' => $this->addIssue->handle($epic, $issue, $input->only('delivers')),
            'leave_out' => $this->leaveOut->handle($epic, $issue, $input->only('reason')),
            'put_back' => $this->putBack->handle($epic, $issue),
            'set_delivers' => $this->updateRow->handle($epic, $issue, $input->only('delivers')),
            default => null,
        };

        if ($input->has('position')) {
            $this->moveIssue->handle($epic, $issue, $input->integer('position'));
        }

        return $this->changed($epic->reference());
    }

    /**
     * Refuse an argument the action would ignore, or one it cannot do without.
     */
    private function checkFits(string $action, Input $input): void
    {
        [$needed, $optional] = match ($action) {
            'add' => [null, ['position', 'delivers']],
            'move' => ['position', []],
            'leave_out' => ['reason', []],
            'put_back' => [null, ['position']],
            default => ['delivers', []],
        };

        if ($needed !== null && ! $input->has($needed)) {
            throw new Refusal("{$action} needs {$needed}.");
        }

        foreach (['position', 'reason', 'delivers'] as $argument) {
            if ($input->has($argument) && $argument !== $needed && ! in_array($argument, $optional, true)) {
                throw new Refusal("{$action} does not take {$argument}. Make that change in its own call.");
            }
        }
    }
}
