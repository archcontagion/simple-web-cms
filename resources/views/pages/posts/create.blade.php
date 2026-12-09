<x-layouts::app :title="__('Add post')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Add post') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="post-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.posts.index', $page)" />
        </div>

        <form id="post-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.posts.store', $page) }}" class="space-y-6">
            @csrf

            @include('pages.posts._form')

            <x-form-actions form="post-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.posts.index', $page)" />
        </form>
    </section>
</x-layouts::app>
