<x-layouts::public
    :title="$post->seoTitleOr($post->title.' – '.$page->title)"
    :description="$post->metaDescriptionOr($post->excerpt(\App\Support\MetaText::DESCRIPTION_LENGTH))"
    :image="$post->shareImageUrlOr(null)"
    :noindex="$post->noindex"
    open-graph-type="article"
>
    <article class="space-y-6">
        <a href="{{ $page->publicUrl() }}" class="text-sm underline-offset-4 hover:underline">
            ← {{ __('Back to :page', ['page' => $page->title]) }}
        </a>

        <header class="space-y-2">
            <h1 class="text-fluid-3xl font-semibold tracking-tight">{{ $post->title }}</h1>
            <time datetime="{{ $post->published_at?->toDateString() }}" class="block text-sm text-zinc-500">
                {{ $post->published_at?->locale(app()->getLocale())->isoFormat('LL') }}
            </time>
        </header>

        <div class="prose prose-zinc dark:prose-invert max-w-none">
            {!! $post->body !!}
        </div>

        @if ($newerPost || $olderPost)
            <nav class="flex flex-wrap justify-between gap-4 border-t border-zinc-200 pt-6 text-sm dark:border-zinc-700">
                <div>
                    @if ($newerPost)
                        <a href="{{ $newerPost->publicUrl() }}" rel="prev" class="underline-offset-4 hover:underline">
                            ‹ {{ $newerPost->title }}
                        </a>
                    @endif
                </div>
                <div class="text-end">
                    @if ($olderPost)
                        <a href="{{ $olderPost->publicUrl() }}" rel="next" class="underline-offset-4 hover:underline">
                            {{ $olderPost->title }} ›
                        </a>
                    @endif
                </div>
            </nav>
        @endif
    </article>
</x-layouts::public>
