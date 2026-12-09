<x-layouts::app :title="__('Add group')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Add group') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="video-group-form" :submit-label="__('Save')" :cancel-url="route('pages.videos.index', $page)" />
        </div>

        <form id="video-group-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.video-groups.store', $page) }}" class="space-y-6">
            @csrf

            @include('pages.video-groups._form')

            <x-form-actions form="video-group-form" :submit-label="__('Save')" :cancel-url="route('pages.videos.index', $page)" />
        </form>
    </section>
</x-layouts::app>
