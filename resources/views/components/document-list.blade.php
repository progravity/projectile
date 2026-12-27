@props(['documents', 'account', 'heading'])

<section class="space-y-3">
    <flux:heading level="2">{{ $heading }}</flux:heading>

    @if ($documents->isEmpty())
        <flux:text>{{ __('No documents yet.') }}</flux:text>
    @else
        <ul class="space-y-1">
            @foreach ($documents as $document)
                <li wire:key="document-{{ $document->public_id }}">
                    <flux:link :href="route('documents.show', $document)" wire:navigate>{{ $document->title }}</flux:link>
                </li>
            @endforeach
        </ul>
    @endif

    @can('contribute', $account)
        <form wire:submit="createDocument" class="max-w-lg space-y-3">
            <flux:input wire:model="documentForm.title" :label="__('New document')" :placeholder="__('Title')" required />
            <flux:button type="submit" size="sm">{{ __('Add document') }}</flux:button>
        </form>
    @endcan
</section>
