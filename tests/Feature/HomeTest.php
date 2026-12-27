<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('verified users see the home page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Home');
});

test('unverified users are sent to verify their email address', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('home'))
        ->assertRedirect(route('verification.notice'));
});
