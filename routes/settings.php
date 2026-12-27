<?php

use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Integrations;
use App\Livewire\Settings\IssueTemplate;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use App\Livewire\Settings\StatusesAndLabels;
use App\Livewire\Settings\WorkflowFacts;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', Profile::class)->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', Appearance::class)->name('appearance.edit');

    Route::livewire('settings/statuses-and-labels', StatusesAndLabels::class)
        ->middleware('auth.current-account')
        ->name('statuses-and-labels.edit');

    Route::livewire('settings/issue-template', IssueTemplate::class)
        ->middleware('auth.current-account')
        ->name('issue-template.edit');
    Route::livewire('settings/workflow-facts', WorkflowFacts::class)
        ->middleware('auth.current-account')
        ->name('workflow-facts.edit');
    Route::livewire('settings/integrations', Integrations::class)
        ->middleware('auth.current-account')
        ->name('integrations.edit');

    Route::livewire('settings/security', Security::class)
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
