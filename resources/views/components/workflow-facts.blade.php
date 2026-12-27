@props(['facts', 'own' => null])

@if ($facts === [])
    <flux:text>{{ __('None set.') }}</flux:text>
@else
    <dl {{ $attributes->class('grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2 text-sm') }}>
        @foreach (App\Enums\WorkflowFact::cases() as $fact)
            @isset($facts[$fact->value])
                <dt class="font-medium">{{ $fact->label() }}</dt>
                <dd class="min-w-0 break-words whitespace-pre-line">{{ $facts[$fact->value] }}@if ($own !== null && ! isset($own[$fact->value])) <span class="text-zinc-500 dark:text-zinc-400">({{ __('from the account') }})</span>@endif</dd>
            @endisset
        @endforeach
    </dl>
@endif
