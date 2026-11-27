<x-layouts::app :title="__('Edit page')">
    <section class="w-full max-w-3xl space-y-6">
        <div>
            <flux:heading size="xl">{{ __('Edit page') }}</flux:heading>
            <flux:subheading>{{ __('Update the title, slug, and rich text content.') }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('pages.update', $page) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.cms._form', [
                'page' => $page,
                'parentOptions' => $parentOptions,
            ])

            <div class="flex items-center gap-2">
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
                <flux:button variant="filled" :href="route('pages.index')">
                    {{ __('Cancel') }}
                </flux:button>
                @if ($page->isPublished())
                    <flux:link :href="$page->publicUrl()" target="_blank" class="ms-auto">
                        {{ __('View public page') }}
                    </flux:link>
                @endif
            </div>
        </form>
    </section>
</x-layouts::app>
