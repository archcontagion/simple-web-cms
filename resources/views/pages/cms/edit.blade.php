<x-layouts::app :title="__('Edit page')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit page') }}</flux:heading>
                <flux:subheading>{{ __('Update the title, slug, and rich text content.') }}</flux:subheading>
            </div>
            <x-form-actions form="page-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.index')" />
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif

        <x-publication-panel
            :content="$livePage"
            :field-labels="['title' => __('Title'), 'slug' => __('Slug'), 'type' => __('Page type'), 'body' => __('Text'), 'parent_id' => __('Parent page'), 'seo_title' => __('SEO title'), 'meta_description' => __('Meta description'), 'share_image_id' => __('Share image'), 'noindex' => __('Hide from search engines')]"
            :action-routes="['publish' => 'pages.publish', 'unpublish' => 'pages.unpublish', 'discard' => 'pages.discard-changes', 'preview' => 'pages.preview']"
            :route-parameters="[$livePage]"
        />

        <form id="page-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.update', $page) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.cms._form', [
                'page' => $page,
                'parentOptions' => $parentOptions,
            ])

            <x-form-actions form="page-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.index')">
                @if ($livePage->isPublished())
                    <flux:link :href="$livePage->publicUrl()" target="_blank" class="ms-auto">
                        {{ __('View public page') }}
                    </flux:link>
                @endif
            </x-form-actions>
        </form>
    </section>
</x-layouts::app>
