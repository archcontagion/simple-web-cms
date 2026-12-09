<x-layouts::app :title="__('Add artwork')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Add artwork') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="artwork-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.artworks.index', $page)" />
        </div>

        <form id="artwork-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.artworks.store', $page) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @include('pages.artworks._form')

            <x-form-actions form="artwork-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.artworks.index', $page)" />
        </form>
    </section>
</x-layouts::app>
