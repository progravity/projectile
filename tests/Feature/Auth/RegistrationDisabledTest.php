<?php

use App\Models\User;

// Set before the app starts, as routes are made only once.
beforeAll(function () {
    $_SERVER['REGISTRATION_ENABLED'] = 'false';
});

afterAll(function () {
    unset($_SERVER['REGISTRATION_ENABLED']);
});

test('the sign-up page is not found', function () {
    $this->get('/register')->assertNotFound();
});

test('nobody can sign up', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseEmpty(User::class);
});

test('the login page does not link to sign-up', function () {
    $this->get(route('login'))
        ->assertSee('Log in to your account')
        ->assertDontSee('Sign up')
        ->assertDontSee('/register');
});

test('users can still log in', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('a password can still be reset', function () {
    $this->get(route('password.request'))->assertOk();
});

test('a connection can still be authorized', function () {
    $user = owner();
    $query = authorizationQuery(registerClaude());

    $this->get(route('passport.authorizations.authorize', $query))->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('passport.authorizations.authorize', $query))->assertOk();
});
