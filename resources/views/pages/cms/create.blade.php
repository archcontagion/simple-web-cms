<x-layouts::app :title="__('Create page')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Create page') }}</flux:heading>
                <flux:subheading>{{ __('Add a title, slug, and rich text content.') }}</flux:subheading>
            </div>
            <x-form-actions form="page-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.index')" />
        </div>

        <form id="page-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.store') }}" class="space-y-6">
            @csrf

            @include('pages.cms._form', [
                'parentOptions' => $parentOptions,
                'parentId' => $parentId,
            ])

            <x-form-actions form="page-form" :submit-label="__('Save as draft')" :publish-label="__('Save & publish')" :cancel-url="route('pages.index')" />
        </form>
    </section>
</x-layouts::app>
