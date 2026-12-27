@props(['entry'])

@php($color = match ($entry->outcome) {
    App\Enums\RunOutcome::Closed => 'green',
    App\Enums\RunOutcome::NeedsReview, App\Enums\RunOutcome::SetAside => 'amber',
    App\Enums\RunOutcome::Stopped => 'red',
    null => 'zinc',
})

<flux:badge size="sm" :$color>{{ $entry->outcome?->label() ?? __('No outcome yet') }}</flux:badge>
