@props(['facts', 'own' => null, 'stacked' => false])

@if ($facts === [])
    <p class="text-sm text-muted">{{ __('None set.') }}</p>
@else
    <dl {{ $attributes->class(['text-sm', 'space-y-3' => $stacked, 'grid gap-x-6 gap-y-3 sm:grid-cols-[max-content_1fr]' => ! $stacked]) }}>
        @foreach (App\Enums\WorkflowFact::cases() as $fact)
            @isset($facts[$fact->value])
                <div @class(['contents' => ! $stacked])>
                    <dt class="font-medium">{{ $fact->label() }}</dt>
                    <dd class="min-w-0 break-words whitespace-pre-line text-muted">{{ $facts[$fact->value] }}@if ($own !== null && ! isset($own[$fact->value])) ({{ __('from the account') }})@endif</dd>
                </div>
            @endisset
        @endforeach
    </dl>
@endif
