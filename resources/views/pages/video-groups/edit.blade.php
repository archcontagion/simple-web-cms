<x-layouts::app :title="__('Edit group')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit group') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="video-group-form" :submit-label="__('Save')" :cancel-url="route('pages.videos.index', $page)" />
        </div>

        <form id="video-group-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.video-groups.update', [$page, $videoGroup]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.video-groups._form', ['videoGroup' => $videoGroup])

            <x-form-actions form="video-group-form" :submit-label="__('Save')" :cancel-url="route('pages.videos.index', $page)" />
        </form>
    </section>
</x-layouts::app>
