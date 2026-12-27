<?php

use App\Actions\FollowUps\AddFollowUp;
use App\Actions\FollowUps\CloseFollowUp;
use App\Actions\FollowUps\TurnFollowUpIntoIssue;
use App\Enums\StatusKind;
use App\Models\FollowUp;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Run;
use Illuminate\Validation\ValidationException;

it('adds an open follow-up with where it came from', function () {
    $run = Run::factory()->create();
    $issue = Issue::factory()->for($run->project)->create();

    $followUp = app(AddFollowUp::class)->handle($run->project, $run->account->owner, ['text' => ' Ask for keys '], $run, $issue);

    expect($followUp->fresh())->text->toBe('Ask for keys')->isOpen()->toBeTrue()
        ->account_id->toBe($run->account_id)->run_id->toBe($run->id)->issue_id->toBe($issue->id)
        ->author->is($run->account->owner)->toBeTrue()
        ->and($run->project->history()->first()->what)->toBe('added the follow-up “Ask for keys”');
});

it('refuses a follow-up with no text, or from another project', function () {
    $project = Project::factory()->create();
    $elsewhere = Issue::factory()->for(Project::factory()->for($project->account)->create())->create();
    $add = app(AddFollowUp::class);

    expect(fn () => $add->handle($project, $project->account->owner, ['text' => ' ']))
        ->toThrow(ValidationException::class, 'The text field is required.')
        ->and(fn () => $add->handle($project, $project->account->owner, ['text' => 'One'], issue: $elsewhere))
        ->toThrow(ValidationException::class, 'That issue is in another project.')
        ->and(FollowUp::count())->toBe(0);
});

it('closes a follow-up as handled, once', function () {
    $this->freezeSecond();
    $followUp = FollowUp::factory()->create(['text' => 'Ask for keys']);

    app(CloseFollowUp::class)->handle($followUp);

    expect($followUp->fresh())->closed_at->equalTo(now())->toBeTrue()->became_issue_id->toBeNull()
        ->and($followUp->project->history()->first()->what)->toBe('closed the follow-up “Ask for keys” as handled')
        ->and(fn () => app(CloseFollowUp::class)->handle($followUp))->toThrow(ValidationException::class, 'That follow-up is already closed.');
});

it('turns a follow-up into an issue, and links the two', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $followUp = FollowUp::factory()->for($project)->create(['text' => "Ask for keys\nThe provider has them."]);

    $issue = app(TurnFollowUpIntoIssue::class)->handle($followUp, $project->account->owner);

    expect($issue->fresh())->title->toBe('Ask for keys')->description->toBe("Ask for keys\nThe provider has them.")
        ->status->kind->toBe(StatusKind::Backlog)->madeFromFollowUp->is($followUp)->toBeTrue()
        ->and($followUp->fresh())->isOpen()->toBeFalse()->becameIssue->is($issue)->toBeTrue()
        ->and($project->history()->first()->what)->toBe('turned the follow-up “Ask for keys The provider has them.” into CB-1');
});

it('files no issue for a follow-up that is closed', function () {
    $followUp = FollowUp::factory()->closed()->create();

    expect(fn () => app(TurnFollowUpIntoIssue::class)->handle($followUp, $followUp->project->account->owner))
        ->toThrow(ValidationException::class, 'That follow-up is already closed.')
        ->and(Issue::count())->toBe(0);
});
