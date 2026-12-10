<x-layouts::app :title="__('Edit post')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit post') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="post-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.posts.index', $page)" />
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif

        <x-publication-panel
            :content="$livePost"
            :field-labels="['title' => __('Title'), 'slug' => __('Slug'), 'body' => __('Text'), 'published_at' => __('Publication date'), 'seo_title' => __('SEO title'), 'meta_description' => __('Meta description'), 'share_image_id' => __('Share image'), 'noindex' => __('Hide from search engines')]"
            :action-routes="['publish' => 'pages.posts.publish', 'unpublish' => 'pages.posts.unpublish', 'discard' => 'pages.posts.discard-changes', 'preview' => 'pages.posts.preview']"
            :route-parameters="[$page, $livePost]"
        />

        <form id="post-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.posts.update', [$page, $post]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.posts._form', ['post' => $post])

            <x-form-actions form="post-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.posts.index', $page)">
                @if ($livePost->isPublished() && $page->isPublished())
                    <flux:link :href="$livePost->publicUrl()" target="_blank" class="ms-auto">
                        {{ __('View public page') }}
                    </flux:link>
                @endif
            </x-form-actions>
        </form>
    </section>
</x-layouts::app>
