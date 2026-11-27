<x-layouts::app :title="__('Create page')">
    <section class="w-full max-w-3xl space-y-6">
        <div>
            <flux:heading size="xl">{{ __('Create page') }}</flux:heading>
            <flux:subheading>{{ __('Add a title, slug, and rich text content.') }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('pages.store') }}" class="space-y-6">
            @csrf

            @include('pages.cms._form', [
                'parentOptions' => $parentOptions,
                'parentId' => $parentId,
            ])

            <div class="flex items-center gap-2">
                <flux:button variant="primary" type="submit">{{ __('Create') }}</flux:button>
                <flux:button variant="filled" :href="route('pages.index')">
                    {{ __('Cancel') }}
                </flux:button>
            </div>
        </form>
    </section>
</x-layouts::app>
