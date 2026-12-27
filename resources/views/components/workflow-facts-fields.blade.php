@props(['inherited' => []])

@foreach (App\Enums\WorkflowFact::cases() as $fact)
    @if ($fact->isOneLine())
        <flux:input wire:key="fact-{{ $fact->value }}" wire:model="facts.{{ $fact->value }}" :label="$fact->label()" :placeholder="$inherited[$fact->value] ?? ''" maxlength="255" />
    @else
        <flux:textarea wire:key="fact-{{ $fact->value }}" wire:model="facts.{{ $fact->value }}" :label="$fact->label()" :placeholder="$inherited[$fact->value] ?? ''" rows="3" />
    @endif
@endforeach
