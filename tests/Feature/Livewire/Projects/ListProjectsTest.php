<?php

use App\Actions\PickUp\WritePickUp;
use App\Livewire\Projects\ListProjects;
use App\Models\Document;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\User;
use JamesGifford\Auth\Accounts\Services\AccountService;
use JamesGifford\Auth\SystemRole;
use Livewire\Livewire;

it('is where signing in leads', function () {
    $user = User::factory()->withAccount()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('home', absolute: false));
    $this->get(route('home'))->assertSeeLivewire(ListProjects::class)->assertSee('No projects yet.');
});

it('sends guests to sign in and unverified users to verify', function () {
    $this->get(route('home'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->withAccount()->create())
        ->get(route('home'))->assertRedirect(route('verification.notice'));
});

it('forbids a user who has no account', function () {
    $this->actingAs(User::factory()->create()->refresh())->get(route('home'))->assertForbidden();
});

it('lists the account\'s projects and account-wide documents, and no one else\'s', function () {
    $user = User::factory()->withAccount()->create();
    $account = $user->ownedAccounts()->sole();
    $project = Project::factory()->for($account)->create(['name' => 'My project']);
    Document::factory()->for($account)->create(['title' => 'Account note']);
    Document::factory()->for($account)->for($project)->create(['title' => 'Project note']);
    Project::factory()->create(['name' => 'Their project']);
    Document::factory()->create(['title' => 'Their note']);

    $this->actingAs($user)->get(route('home'))
        ->assertSee(['My project', 'Account note'])
        ->assertDontSee(['Project note', 'Their project', 'Their note']);
});

it('creates a project and opens it', function () {
    $user = User::factory()->withAccount()->create();

    Livewire::actingAs($user)->test(ListProjects::class)
        ->set('projectForm.name', 'CodeBearing')
        ->set('projectForm.prefix', 'CB')
        ->call('createProject')
        ->assertRedirect(route('projects.show', 'CB'));

    expect($user->ownedAccounts()->sole()->projects()->sole()->prefix)->toBe('CB');
});

it('shows errors beside the form\'s own fields', function () {
    Livewire::actingAs(User::factory()->withAccount()->create())->test(ListProjects::class)
        ->set('projectForm.name', 'CodeBearing')
        ->set('projectForm.prefix', 'cb')
        ->call('createProject')
        ->assertHasErrors('projectForm.prefix')
        ->assertSee('The prefix must be 2 to 5 capital letters.');
});

it('creates an account-wide document and opens it', function () {
    $user = User::factory()->withAccount()->create();

    $page = Livewire::actingAs($user)->test(ListProjects::class)
        ->set('documentForm.title', 'Notes')
        ->call('createDocument');

    $document = Document::sole();
    $page->assertRedirect(route('documents.show', $document));
    expect($document)->project_id->toBeNull()->account_id->toBe($user->current_account_id);
});

it('lets a viewer look but not change', function () {
    $project = Project::factory()->create(['name' => 'Shared']);
    $viewer = User::factory()->memberOf($project->account, SystemRole::VIEWER)->create();

    Livewire::actingAs($viewer)->test(ListProjects::class)
        ->assertSee('Shared')
        ->assertDontSee('Add a project')
        ->set('projectForm', ['name' => 'Mine', 'prefix' => 'MI'])
        ->call('createProject')
        ->assertForbidden();

    expect(Project::count())->toBe(1);
});

it('keeps an open page in its account after the user switches to another', function () {
    $user = User::factory()->withAccount()->create();
    $first = $user->ownedAccounts()->sole();
    $page = Livewire::actingAs($user)->test(ListProjects::class);
    $second = app(AccountService::class)->create($user);
    $user->switchToAccount($second);

    $page->set('projectForm', ['name' => 'Mine', 'prefix' => 'MI'])->call('createProject');

    expect(Project::sole()->account_id)->toBe($first->id);
});

it('stops working once the user has left the account', function () {
    $account = User::factory()->withAccount()->create()->ownedAccounts()->sole();
    $member = User::factory()->memberOf($account, SystemRole::MEMBER)->create();
    $page = Livewire::actingAs($member)->test(ListProjects::class);
    app(AccountService::class)->detachUser($account, $member);

    $page->set('projectForm.name', 'Mine')->assertNotFound();
});

it('shows each project\'s first step that is not done, and how much is waiting', function () {
    $project = Project::factory()->create(['name' => 'Alpha']);
    Project::factory()->for($project->account)->create(['name' => 'Beta']);
    app(WritePickUp::class)->handle($project, $project->account->owner, ['steps' => [
        ['text' => 'Pull the changes', 'is_done' => true], ['text' => 'Try a booking', 'command' => '/epic-run booking'], ['text' => 'Go on', 'command' => '/epic-run after'],
    ]]);
    FollowUp::factory()->count(2)->for($project)->create();

    $this->actingAs($project->account->owner)->get(route('home'))
        ->assertSeeInOrder(['Alpha', 'Next: Try a booking', '2 waiting on you', 'Beta', 'No next step.', 'Nothing waiting'])
        ->assertSee('data-copy="/epic-run booking"', escape: false)
        ->assertDontSee(['Pull the changes', 'Go on', '/epic-run after']);
});
