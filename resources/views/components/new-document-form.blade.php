@props(['main' => true])

{{-- Adds a document to the page's project, or to the account. --}}
<form wire:submit="createDocument" id="new-document" {{ $attributes->class('space-y-5') }}>
    <h2 class="text-section">{{ __('Add a document') }}</h2>
    <flux:input wire:model="documentForm.title" :label="__('Title')" :description="__('You write its text on its own page.')" required />
    <flux:button type="submit" :variant="$main ? 'primary' : 'outline'">{{ __('Add document') }}</flux:button>
</form>
