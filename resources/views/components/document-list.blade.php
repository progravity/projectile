@props(['documents'])

@if ($documents->isEmpty())
    <p {{ $attributes->class('text-muted') }}>{{ __('No documents yet.') }}</p>
@else
    <ul {{ $attributes }}>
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
