<x-layouts::app :title="__('Edit artwork')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit artwork') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="artwork-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.artworks.index', $page)" />
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif

        <x-publication-panel
            :content="$liveArtwork"
            :field-labels="['title' => __('Title'), 'slug' => __('Slug'), 'description' => __('Description'), 'category_id' => __('Category'), 'artwork_medium_id' => __('Medium'), 'created_on' => __('Created on'), 'image' => __('Image')]"
            :action-routes="['publish' => 'pages.artworks.publish', 'unpublish' => 'pages.artworks.unpublish', 'discard' => 'pages.artworks.discard-changes', 'preview' => 'pages.artworks.preview']"
            :route-parameters="[$page, $liveArtwork]"
        />

        <form id="artwork-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.artworks.update', [$page, $artwork]) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.artworks._form', ['artwork' => $artwork])

            <x-form-actions form="artwork-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.artworks.index', $page)">
                @if ($liveArtwork->isPublished() && $page->isPublished())
                    <flux:link :href="$liveArtwork->publicUrl()" target="_blank" class="ms-auto">
                        {{ __('View public page') }}
                    </flux:link>
                @endif
            </x-form-actions>
        </form>
    </section>
</x-layouts::app>
