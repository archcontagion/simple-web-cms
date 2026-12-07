{{--
    Save and cancel buttons for an admin form. Usable outside the <form> element
    (e.g. next to the page heading): the submit button targets the form by its id.
--}}
@props([
    'form',
    'submitLabel',
    'cancelUrl',
])

<div {{ $attributes->class('flex items-center gap-2') }}>
    {{-- "!" makes the hover colour win over Flux's own (barely visible) primary hover. --}}
    <flux:button
        variant="primary"
        type="submit"
        form="{{ $form }}"
        class="cursor-pointer hover:bg-zinc-600! dark:hover:bg-zinc-300!"
    >{{ $submitLabel }}</flux:button>
    <flux:button variant="filled" :href="$cancelUrl">{{ __('Cancel') }}</flux:button>
    {{ $slot }}
</div>
