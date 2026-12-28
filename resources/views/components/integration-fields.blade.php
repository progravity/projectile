@props(['form', 'roles'])

{{-- The fields of an integration. "form" is the property that holds them. --}}
<div {{ $attributes->class('space-y-5') }}>
    <flux:input wire:model="{{ $form }}.name" maxlength="50" :label="__('Name')" :placeholder="__('My Claude')" required />
    <flux:radio.group wire:model="{{ $form }}.role" :label="__('Role')">
        @foreach ($roles as $role)
            <flux:radio :value="$role->value" :label="$role->label()" :description="$role->description()" />
        @endforeach
    </flux:radio.group>
    <flux:input wire:model="{{ $form }}.model" maxlength="100" :label="__('Fixed model (optional)')" :description="__('Without one, it states its model when it starts a run.')" :placeholder="__('Fable 5.2')" />
</div>
