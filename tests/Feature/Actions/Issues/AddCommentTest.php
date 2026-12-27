<?php

use App\Actions\Issues\AddComment;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('adds a comment with its author and time', function () {
    $this->freezeSecond();
    $issue = Issue::factory()->create();
    $author = User::factory()->create();

    app(AddComment::class)->handle($issue, $author, ['body' => '**Yes**']);

    expect($issue->comments()->sole())
        ->body->toBe('**Yes**')
        ->account_id->toBe($issue->account_id)
        ->created_at->equalTo(now())->toBeTrue()
        ->author->is($author)->toBeTrue();
});

it('rejects an empty comment', function () {
    $issue = Issue::factory()->create();

    expect(fn () => app(AddComment::class)->handle($issue, User::factory()->create(), ['body' => " \n"]))
        ->toThrow(ValidationException::class, 'The body field is required.');
    expect($issue->comments()->count())->toBe(0);
});
