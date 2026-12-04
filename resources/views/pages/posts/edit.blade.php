<x-layouts::app :title="__('Edit post')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit post') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="post-form" :submit-label="__('Save')" :cancel-url="route('pages.posts.index', $page)" />
        </div>

        <form id="post-form" method="POST" action="{{ route('pages.posts.update', [$page, $post]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.posts._form', ['post' => $post])

            <x-form-actions form="post-form" :submit-label="__('Save')" :cancel-url="route('pages.posts.index', $page)">
                @if ($post->isPublished() && $page->isPublished())
                    <flux:link :href="$post->publicUrl()" target="_blank" class="ms-auto">
                        {{ __('View public page') }}
                    </flux:link>
                @endif
            </x-form-actions>
        </form>
    </section>
</x-layouts::app>
