<x-layouts::app :title="__('Add video')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Add video') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="video-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.videos.index', $page)" />
        </div>

        <form id="video-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.videos.store', $page) }}" class="space-y-6">
            @csrf

            @include('pages.videos._form')

            <x-form-actions form="video-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.videos.index', $page)" />
        </form>
    </section>
</x-layouts::app>
