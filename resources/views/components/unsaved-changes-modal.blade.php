{{-- Shown by resources/js/unsaved-changes-guard.js when leaving a form with unsaved changes. --}}
<div
    data-unsaved-changes-modal
    hidden
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
>
    <div
        class="w-full max-w-md space-y-4 rounded-xl bg-white p-6 shadow-xl dark:bg-zinc-900"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="unsaved-changes-title"
        aria-describedby="unsaved-changes-description"
    >
        <flux:heading size="lg" id="unsaved-changes-title">{{ __('Unsaved changes') }}</flux:heading>
        <flux:text id="unsaved-changes-description">
            {{ __('You have changes that are not saved yet. If you leave this page now, they are lost.') }}
        </flux:text>

        <div class="flex flex-wrap justify-end gap-2">
            <flux:button variant="danger" type="button" data-unsaved-changes-leave class="cursor-pointer">{{ __('Leave without saving') }}</flux:button>
            <flux:button variant="primary" type="button" data-unsaved-changes-stay class="cursor-pointer">{{ __('Stay on page') }}</flux:button>
        </div>
    </div>
</div>
