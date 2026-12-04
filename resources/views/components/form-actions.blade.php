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
    <flux:button variant="primary" type="submit" form="{{ $form }}">{{ $submitLabel }}</flux:button>
    <flux:button variant="filled" :href="$cancelUrl">{{ __('Cancel') }}</flux:button>
    {{ $slot }}
</div>
