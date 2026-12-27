<?php

use App\Actions\Epics\AddIssueToEpic;
use App\Actions\Epics\LeaveIssueOut;
use App\Actions\Epics\MoveIssueInRunOrder;
use App\Actions\Epics\PutIssueInRunOrder;
use App\Actions\Epics\RemoveIssueFromEpic;
use App\Actions\Epics\UpdateRunOrderRow;
use App\Actions\Issues\AddIssueNeed;
use App\Models\Epic;
use App\Models\EpicIssue;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

/**
 * An epic whose run order holds CB-1, CB-2 and so on.
 */
function epicOf(int $issues): Epic
{
    return Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues($issues)->create();
}

/**
 * Record that one of the project's issues needs another, by number.
 */
function need(Epic $epic, int $number, int $needed): void
{
    app(AddIssueNeed::class)->handle($epic->project->issues()->where('number', $number)->sole(), "CB-{$needed}");
}

/**
 * The issue numbers in the run order, by position.
 *
 * @return array<int, int>
 */
function runOrder(Epic $epic): array
{
    return $epic->runOrder()->with('issue')->get()
        ->mapWithKeys(fn (EpicIssue $row) => [$row->position => $row->issue->number])->all();
}

it('adds an issue at the end of the run order with what it delivers', function () {
    $epic = epicOf(2);
    Issue::factory()->for($epic->project)->create();

    app(AddIssueToEpic::class)->handle($epic, 'cb-3', ['delivers' => 'A page']);

    expect(runOrder($epic))->toBe([1 => 1, 2 => 2, 3 => 3])
        ->and($epic->runOrder()->get()->last())->delivers->toBe('A page')->account_id->toBe($epic->account_id);
});

it('refuses an issue that is already in an epic', function () {
    $epic = epicOf(1);
    $epic->update(['name' => 'Local demo']);
    $other = Epic::factory()->for($epic->project)->create();

    foreach ([$epic, $other] as $target) {
        expect(fn () => app(AddIssueToEpic::class)->handle($target, 'CB-1'))
            ->toThrow(ValidationException::class, 'CB-1 is already in the epic Local demo.');
    }

    expect(EpicIssue::count())->toBe(1);
});

it('refuses an issue of another project', function () {
    $epic = epicOf(0);
    $other = Issue::factory()->for(Project::factory()->for($epic->project->account))->create();

    expect(fn () => app(AddIssueToEpic::class)->handle($epic, $other->identifier()))
        ->toThrow(ValidationException::class, 'There is no such issue in this project.');
});

it('refuses to add an issue behind one that needs it', function () {
    $epic = epicOf(1);
    Issue::factory()->for($epic->project)->create();
    need($epic, 1, 2);

    expect(fn () => app(AddIssueToEpic::class)->handle($epic, 'CB-2'))
        ->toThrow(ValidationException::class, 'CB-1 needs CB-2, so CB-2 must come first in the run order.');
    expect(runOrder($epic))->toBe([1 => 1]);
});

it('says what an issue delivers in one line', function () {
    $epic = epicOf(1);

    app(UpdateRunOrderRow::class)->handle($epic, 'CB-1', ['delivers' => 'A page']);

    expect($epic->epicIssues()->sole()->delivers)->toBe('A page');
    expect(fn () => app(UpdateRunOrderRow::class)->handle($epic, 'CB-1', ['delivers' => "A page\nand more"]))
        ->toThrow(ValidationException::class, 'The delivers must be one line.');
});

it('moves an issue and shifts the ones between', function (string $identifier, int $position, array $order) {
    $epic = epicOf(4);

    $row = app(MoveIssueInRunOrder::class)->handle($epic, $identifier, $position);

    expect(array_values(runOrder($epic)))->toBe($order)
        ->and(array_keys(runOrder($epic)))->toBe([1, 2, 3, 4])
        ->and($row->position)->toBe($position);
})->with([
    'up' => ['CB-4', 2, [1, 4, 2, 3]],
    'down' => ['CB-1', 3, [2, 3, 1, 4]],
    'to the end' => ['CB-2', 4, [1, 3, 4, 2]],
    'nowhere' => ['CB-2', 2, [1, 2, 3, 4]],
]);

it('refuses a position outside the run order', function (int $position) {
    $epic = epicOf(2);

    expect(fn () => app(MoveIssueInRunOrder::class)->handle($epic, 'CB-1', $position))
        ->toThrow(ValidationException::class, 'Choose a position from 1 to 2.');
})->with([0, 3]);

it('refuses a move that puts an issue ahead of one it needs', function (string $identifier, int $position) {
    $epic = epicOf(3);
    need($epic, 3, 1);

    expect(fn () => app(MoveIssueInRunOrder::class)->handle($epic, $identifier, $position))
        ->toThrow(ValidationException::class, 'CB-3 needs CB-1, so CB-1 must come first in the run order.');
    expect(runOrder($epic))->toBe([1 => 1, 2 => 2, 3 => 3]);
})->with([
    'moving the one that needs' => ['CB-3', 1],
    'moving the one needed' => ['CB-1', 3],
]);

it('refuses a new need that the run order breaks, and allows one it does not', function () {
    $epic = epicOf(2);

    expect(fn () => need($epic, 1, 2))
        ->toThrow(ValidationException::class, 'CB-1 comes before CB-2 in the run order. Move it after CB-2 first.');
    expect($epic->project->issues()->where('number', 1)->sole()->needs()->count())->toBe(0);

    need($epic, 2, 1);
    expect($epic->project->issues()->where('number', 2)->sole()->needs()->count())->toBe(1);
});

it('allows a new need between issues that are not in one run order', function () {
    $epic = epicOf(2);
    Epic::factory()->for($epic->project)->withIssues(2)->create();
    app(LeaveIssueOut::class)->handle($epic, 'CB-2', ['reason' => 'Later']);

    need($epic, 1, 2);
    need($epic, 1, 4);

    expect($epic->project->issues()->where('number', 1)->sole()->needs()->count())->toBe(2);
});

it('leaves an issue out with a reason and closes the gap', function () {
    $epic = epicOf(3);

    app(LeaveIssueOut::class)->handle($epic, 'CB-2', ['reason' => 'Needs a decision']);

    expect(runOrder($epic))->toBe([1 => 1, 2 => 3])
        ->and($epic->leftOut()->sole())->left_out_reason->toBe('Needs a decision')->issue->number->toBe(2);
});

it('requires a reason to leave an issue out', function () {
    $epic = epicOf(1);

    expect(fn () => app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => ' ']))
        ->toThrow(ValidationException::class, 'The reason field is required.');
    expect(runOrder($epic))->toBe([1 => 1]);
});

it('puts an issue that was left out at the end of the run order', function () {
    $epic = epicOf(3);
    app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => 'Later']);

    app(PutIssueInRunOrder::class)->handle($epic, 'CB-1');

    expect(runOrder($epic))->toBe([1 => 2, 2 => 3, 3 => 1])
        ->and($epic->epicIssues()->whereNotNull('left_out_reason')->count())->toBe(0);
});

it('refuses to put an issue back behind one that needs it', function () {
    $epic = epicOf(2);
    need($epic, 2, 1);
    app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => 'Later']);

    expect(fn () => app(PutIssueInRunOrder::class)->handle($epic, 'CB-1'))
        ->toThrow(ValidationException::class, 'CB-2 needs CB-1, so CB-1 must come first in the run order.');
    expect($epic->leftOut()->sole()->left_out_reason)->toBe('Later');
});

it('refuses to move an issue that is left out, or put back one that is not', function () {
    $epic = epicOf(2);
    app(LeaveIssueOut::class)->handle($epic, 'CB-1', ['reason' => 'Later']);

    expect(fn () => app(MoveIssueInRunOrder::class)->handle($epic, 'CB-1', 1))
        ->toThrow(ValidationException::class, 'That issue is left out of the run.');
    expect(fn () => app(PutIssueInRunOrder::class)->handle($epic, 'CB-2'))
        ->toThrow(ValidationException::class, 'That issue is already in the run order.');
});

it('removes an issue from the epic, so another can have it', function () {
    $epic = epicOf(3);
    $other = Epic::factory()->for($epic->project)->create();

    app(RemoveIssueFromEpic::class)->handle($epic, 'CB-1');
    app(AddIssueToEpic::class)->handle($other, 'CB-1');

    expect(runOrder($epic))->toBe([1 => 2, 2 => 3])
        ->and(runOrder($other))->toBe([1 => 1]);
});

it('does not change the place of an issue in another epic', function (Closure $change) {
    $epic = epicOf(1);
    $other = Epic::factory()->for($epic->project)->withIssues(1)->create();

    expect(fn () => $change($epic))->toThrow(ValidationException::class, 'There is no such issue in this epic.');
    expect(runOrder($other))->toBe([1 => 2]);
})->with([
    'move' => fn (Epic $epic) => app(MoveIssueInRunOrder::class)->handle($epic, 'CB-2', 1),
    'leave out' => fn (Epic $epic) => app(LeaveIssueOut::class)->handle($epic, 'CB-2', ['reason' => 'Later']),
    'remove' => fn (Epic $epic) => app(RemoveIssueFromEpic::class)->handle($epic, 'CB-2'),
]);
