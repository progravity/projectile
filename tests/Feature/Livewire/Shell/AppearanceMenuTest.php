<?php

use App\Enums\ThemeColor;
use App\Enums\ThemeMode;
use App\Livewire\Shell\AppearanceMenu;
use App\Models\User;
use Livewire\Livewire;

it('gives a new user Copper and System', function () {
    expect(User::factory()->create()->fresh())
        ->theme_color->toBe(ThemeColor::Copper)
        ->theme_mode->toBe(ThemeMode::System);
});

it('saves a color and a mode on the user', function () {
    $user = owner();

    Livewire::actingAs($user)->test(AppearanceMenu::class)->call('save', 'teal', 'dark')->assertHasNoErrors();

    expect($user->fresh())->theme_color->toBe(ThemeColor::Teal)->theme_mode->toBe(ThemeMode::Dark);
});

it('refuses a value that is not in the list', function (string $color, string $mode, string $field) {
    $user = owner();

    Livewire::actingAs($user)->test(AppearanceMenu::class)->call('save', $color, $mode)->assertHasErrors($field);

    expect($user->fresh())->theme_color->toBe(ThemeColor::Copper)->theme_mode->toBe(ThemeMode::System);
})->with([
    'color' => ['red', 'dark', 'color'],
    'no color' => ['', 'dark', 'color'],
    'mode' => ['teal', 'dim', 'mode'],
    'no mode' => ['teal', '', 'mode'],
]);

it('has the saved theme in the page when it first loads', function (string $color, string $mode, bool $isDark) {
    $user = owner();
    $user->forceFill(['theme_color' => $color, 'theme_mode' => $mode])->save();

    $html = $this->actingAs($user)->get('/')->assertOk()->getContent();
    preg_match('/<html[^>]*>/', $html, $tag);

    expect($tag[0])->toContain("data-color=\"{$color}\"", "data-mode=\"{$mode}\"")
        ->and(str_contains($tag[0], 'class="dark"'))->toBe($isDark);
})->with([
    ['plum', 'dark', true],
    ['blue', 'light', false],
    ['copper', 'system', false],
]);

it('shows signed-out pages in Copper and System', function () {
    $this->get(route('login'))->assertSee('data-color="copper" data-mode="system"', escape: false);
});
