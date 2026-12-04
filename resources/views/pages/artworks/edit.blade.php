<x-layouts::app :title="__('Edit artwork')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit artwork') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="artwork-form" :submit-label="__('Save')" :cancel-url="route('pages.artworks.index', $page)" />
        </div>

        <form id="artwork-form" method="POST" action="{{ route('pages.artworks.update', [$page, $artwork]) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.artworks._form', ['artwork' => $artwork])

            <x-form-actions form="artwork-form" :submit-label="__('Save')" :cancel-url="route('pages.artworks.index', $page)">
                @if ($artwork->isPublished() && $page->isPublished())
                    <flux:link :href="$artwork->publicUrl()" target="_blank" class="ms-auto">
                        {{ __('View public page') }}
                    </flux:link>
                @endif
            </x-form-actions>
        </form>
    </section>
</x-layouts::app>
