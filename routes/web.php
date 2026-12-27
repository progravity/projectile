<?php

use App\Http\Controllers\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/', 'home')->name('home');
});

// Replaces Fortify's route of the same URI and name, whose link carries the
// user's integer key.
Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

require __DIR__.'/settings.php';
