<?php

use App\Http\Controllers\VerifyEmailController;
use App\Livewire\Documents\ShowDocument;
use App\Livewire\Epics\ShowEpic;
use App\Livewire\Issues\ShowIssue;
use App\Livewire\Projects\ListProjects;
use App\Livewire\Projects\ShowProject;
use App\Livewire\Runs\ShowRun;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'auth.current-account'])->group(function () {
    Route::livewire('/', ListProjects::class)->name('home');
    Route::livewire('projects/{prefix}', ShowProject::class)->name('projects.show');
    Route::livewire('epics/{epicId}', ShowEpic::class)->name('epics.show');
    Route::livewire('issues/{identifier}', ShowIssue::class)->name('issues.show');
    Route::livewire('runs/{runId}', ShowRun::class)->name('runs.show');
    Route::livewire('documents/{documentId}', ShowDocument::class)->name('documents.show');
});

// Replaces Fortify's route of the same URI and name, whose link carries the
// user's integer key.
Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

require __DIR__.'/settings.php';
