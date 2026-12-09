<x-layouts::app :title="__('Edit video')">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Edit video') }}</flux:heading>
                <flux:subheading>{{ $page->title }}</flux:subheading>
            </div>
            <x-form-actions form="video-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.videos.index', $page)" />
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif

        <x-publication-panel
            :content="$liveVideo"
            :field-labels="['title' => __('Title'), 'description' => __('Description')]"
            :action-routes="['publish' => 'pages.videos.publish', 'unpublish' => 'pages.videos.unpublish', 'discard' => 'pages.videos.discard-changes', 'preview' => 'pages.videos.preview']"
            :route-parameters="[$page, $liveVideo]"
        />

        <form id="video-form" method="POST" data-unsaved-changes-guard action="{{ route('pages.videos.update', [$page, $video]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('pages.videos._form', ['video' => $video])

            <x-form-actions form="video-form" :submit-label="__('Save')" :publish-label="__('Save & publish')" :cancel-url="route('pages.videos.index', $page)">
                @if ($liveVideo->isPublished() && $page->isPublished())
                    <flux:link :href="$page->publicUrl()" target="_blank" class="ms-auto">{{ __('View video gallery') }}</flux:link>
                @endif
            </x-form-actions>
        </form>
    </section>
</x-layouts::app>
