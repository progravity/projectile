<?php

use App\Actions\Issues\AddIssueNeed;
use App\Models\Epic;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use JamesGifford\Auth\PublicId\PublicId;

const FIRST_RULES_MIGRATION = '2026_12_29_100000_check_rows_before_adding_database_rules';

/**
 * An epic of two issues, one with a label and a need, in the database as it
 * was before the rules. SQLite rebuilds a table to change it, which takes the
 * rows of other tables along inside a transaction, so this ends the test's
 * own. Laravel then builds the database anew for the next test.
 */
function epicBeforeRules(): Epic
{
    $epic = Epic::factory()->for(Project::factory()->create(['prefix' => 'CB']))->withIssues(2)->create();
    $issue = $epic->project->issues()->where('number', 2)->sole();
    $issue->labels()->attach($epic->account->labels()->firstOrFail());
    app(AddIssueNeed::class)->handle($issue, 'CB-1');
    $epic->account->owner->passkeys()->create(['name' => 'Phone', 'credential_id' => 'abc', 'credential' => []]);

    DB::commit();
    $since = DB::table('migrations')->where('migration', '>=', FIRST_RULES_MIGRATION)->count();
    Artisan::call('migrate:rollback', ['--step' => $since]);

    return $epic;
}

it('gives the rows there already are a public ID and keeps their links', function () {
    $epic = epicBeforeRules();
    expect(Schema::hasColumn('projects', 'public_id'))->toBeFalse()->and(DB::table('issue_needs')->count())->toBe(1);

    Artisan::call('migrate');

    $issues = Issue::query()->with(['needs', 'labels'])->orderBy('number')->get();
    expect(PublicId::isValid(Project::sole()->public_id, 'project'))->toBeTrue()
        ->and($issues->every(fn (Issue $issue) => PublicId::isValid($issue->public_id, 'issue')))->toBeTrue()
        ->and($issues->pluck('public_id')->unique())->toHaveCount(2)
        ->and(PublicId::isValid(User::sole()->passkeys()->sole()->public_id, 'passkey'))->toBeTrue()
        ->and($issues[1]->needs->modelKeys())->toBe([$issues[0]->id])
        ->and($issues[1]->labels)->toHaveCount(1)
        ->and(DB::table('issue_need')->value('account_id'))->toBe($epic->account_id)
        ->and($epic->runOrder()->pluck('position')->all())->toBe([1, 2]);
});

it('changes nothing when a row breaks a rule, and names the row', function () {
    $epic = epicBeforeRules();
    DB::table('epic_issues')->update(['position' => 1]);
    DB::table('epics')->update(['status' => 'PLANNED']);

    expect(fn () => Artisan::call('migrate'))->toThrow(RuntimeException::class, "epics {$epic->id}: status has an unknown value.")
        ->and(fn () => Artisan::call('migrate'))->toThrow(RuntimeException::class, "several rows share a position in these epics: {$epic->id}.")
        ->and(Schema::hasColumn('projects', 'public_id'))->toBeFalse();
});
