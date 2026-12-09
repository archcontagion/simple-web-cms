{{--
    Save, (optionally) save-and-publish, and cancel buttons for an admin form. Usable
    outside the <form> element (e.g. next to the page heading): the buttons target the
    form by its id. "Save & publish" sends publish=1; plain saving keeps the live
    version unchanged (see App\Models\Concerns\HasPendingChanges).
--}}
@props([
    'form',
    'submitLabel',
    'cancelUrl',
    'publishLabel' => null,
])

<div {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
    {{-- Listed first, so pressing Enter in a field saves without publishing. --}}
    <flux:button
        :variant="$publishLabel ? 'filled' : 'primary'"
        type="submit"
        form="{{ $form }}"
        @class(['cursor-pointer', 'hover:bg-zinc-600! dark:hover:bg-zinc-300!' => ! $publishLabel])
    >{{ $submitLabel }}</flux:button>

    @if ($publishLabel)
        {{-- "!" makes the hover colour win over Flux's own (barely visible) primary hover. --}}
        <flux:button
            variant="primary"
            type="submit"
            form="{{ $form }}"
            name="publish"
            value="1"
            class="cursor-pointer hover:bg-zinc-600! dark:hover:bg-zinc-300!"
        >{{ $publishLabel }}</flux:button>
    @endif

    <flux:button variant="ghost" :href="$cancelUrl">{{ __('Cancel') }}</flux:button>
    {{ $slot }}
</div>
