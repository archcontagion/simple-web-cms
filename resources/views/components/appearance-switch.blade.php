{{--
    Icon-only light / dark / system switch for the admin layout. Flux stores the choice
    in the browser (localStorage), the same setting as Settings → Appearance. It only
    changes the public site; the admin stays dark (see partials/head.blade.php).
--}}
<flux:radio.group x-data variant="segmented" size="sm" x-model="$flux.appearance" {{ $attributes }}>
    <flux:radio value="light" icon="sun" aria-label="{{ __('Light') }}" title="{{ __('Light') }}" />
    <flux:radio value="dark" icon="moon" aria-label="{{ __('Dark') }}" title="{{ __('Dark') }}" />
    <flux:radio value="system" icon="computer-desktop" aria-label="{{ __('System') }}" title="{{ __('System') }}" />
</flux:radio.group>
