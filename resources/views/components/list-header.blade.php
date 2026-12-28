@props(['title', 'project' => null, 'add' => null, 'to' => null])

{{-- The top of a list: its trail, its title, and a button to the form below it
     that adds to it. "to" is the form's ID. --}}
@if ($project)
    <x-trail :links="[$project->name => route('projects.show', $project->prefix)]" />
@endif
<header class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="min-w-0 text-title break-words">{{ $title }}</h1>
    @if ($add)
        <flux:button href="#{{ $to }}" x-data x-on:click="setTimeout(() => document.querySelector('#{{ $to }} :is(input, textarea)')?.focus({ preventScroll: true }))">{{ $add }}</flux:button>
    @endif
</header>
