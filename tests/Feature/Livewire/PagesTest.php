<?php

use App\Enums\EpicStatus;
use App\Models\Document;
use App\Models\Epic;
use App\Models\FollowUp;
use App\Models\Project;
use App\Models\Run;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

it('loads every page for a signed-in user, in the shell', function () {
    $project = Project::factory()->create(['prefix' => 'CB']);
    $epic = Epic::factory()->for($project)->withIssues(2)->create(['status' => EpicStatus::InProgress]);
    FollowUp::factory()->for($project)->create();
    $ids = [
        'prefix' => 'CB',
        'identifier' => 'CB-1',
        'epicId' => $epic->public_id,
        'runId' => Run::factory()->for($epic)->create()->public_id,
        'documentId' => Document::factory()->for($project->account)->for($project)->create()->public_id,
    ];
    // Every page that is a Livewire component, so that a new one is covered too.
    $pages = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('auth', $route->gatherMiddleware(), true) && isset($route->action['livewire_component']))
        ->map(fn ($route) => route($route->getName(), array_intersect_key($ids, array_flip($route->parameterNames()))));

    $this->actingAs($project->account->owner)->withSession(['auth.password_confirmed_at' => time()]);

    expect($pages->count())->toBeGreaterThanOrEqual(18);
    $pages->each(fn (string $page) => $this->get($page)->assertOk()->assertSee('data-toggle="left"', escape: false));
});

it('loads the profile of a user who has no account', function () {
    $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk()->assertDontSee('New project');
});

it('sends the old appearance page to the profile', function () {
    $this->actingAs(owner())->get('/settings/appearance')->assertRedirect('/settings/profile');
});

it('loads the signed-out pages for a guest', function (string $page) {
    $this->get($page)->assertOk()->assertSee(['Projectile', 'data-color="copper" data-mode="system"'], escape: false);
})->with(['/login', '/register', '/forgot-password', '/reset-password/token']);

it('shows an error on a page of its own', function (int $code, string $heading) {
    Route::get('/test-error', fn () => abort($code));

    $this->get('/test-error')->assertStatus($code)->assertSee([$heading, "Error {$code}", 'Go to Projectile']);
})->with([
    [401, 'Please sign in'],
    [403, 'This page is not open to you'],
    [404, 'There is nothing here'],
    [405, 'That did not work'],
    [419, 'This page was open too long'],
    [429, 'Too many tries'],
    [500, 'Something went wrong'],
    [502, 'Something went wrong'],
]);

it('shows an error page in the colors of the user who is signed in', function () {
    $user = owner();
    $user->forceFill(['theme_color' => 'teal', 'theme_mode' => 'dark'])->save();

    $this->actingAs($user)->get('/projects/NONE')->assertNotFound()->assertSee('data-color="teal" data-mode="dark"', escape: false);
});

it('offers to send word when the app is back from maintenance', function () {
    // With no middleware, as in maintenance, so nothing of the session is there.
    Route::get('/test-down', fn () => abort(503));

    $this->get('/test-down')->assertServiceUnavailable()
        ->assertSee(['right back', 'name="context" value="maintenance"', 'name="email"'], escape: false);
    $this->get('/test-down?hold=invalid')->assertSee('Please enter a valid email address.');
});

it('renders the other pages of Hold', function (string $view, string $text) {
    $this->view("hold::{$view}")->assertSee($text);
})->with([
    ['prelaunch', 'launching soon'],
    ['unsubscribed', 'unsubscribed'],
    ['verified', 'confirmed'],
]);

it('uses no raw color in its pages', function () {
    $names = 'slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';
    $raw = collect(File::allFiles(resource_path('views')))
        ->reject(fn ($file) => str_contains($file->getPathname(), '/hold/mail/'))
        ->flatMap(fn ($file) => preg_match_all("/#[0-9a-f]{6}\\b|\\b(?:bg|text|border|ring|fill|stroke|divide|outline)-(?:(?:{$names})-\\d+|white|black)\\b/i", $file->getContents(), $found) ? [$file->getRelativePathname() => $found[0]] : []);

    expect($raw->all())->toBe([]);
});
