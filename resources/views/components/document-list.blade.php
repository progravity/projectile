@props(['documents', 'account'])

<div {{ $attributes }}>
    @if ($documents->isEmpty())
        <p class="text-muted">{{ __('No documents yet.') }}</p>
    @else
        <ul>
            @foreach ($documents as $document)
                <x-row wire:key="document-{{ $document->public_id }}">
                    <a href="{{ route('documents.show', $document) }}" wire:navigate class="link">{{ $document->title }}</a>
                    @if ($document->is_featured)
                        <x-slot:end><span class="text-muted">{{ __('Featured') }}</span></x-slot:end>
                    @endif
                </x-row>
            @endforeach
        </ul>
    @endif

    @can('contribute', $account)
        <form wire:submit="createDocument" class="mt-8 space-y-4">
            <flux:input wire:model="documentForm.title" :label="__('New document')" :placeholder="__('Title')" required />
            <flux:button type="submit">{{ __('Add document') }}</flux:button>
        </form>
    @endcan
</div>
