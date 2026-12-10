<x-layouts::public
    :title="$page->seoTitleOr($page->title)"
    :description="$page->metaDescriptionOr(\App\Support\MetaText::fromHtml($page->body))"
    :image="$page->shareImageUrlOr(null)"
    :noindex="$page->noindex"
>
    <article class="space-y-6">
        <header>
            <h1 class="text-fluid-3xl font-semibold tracking-tight">{{ $page->title }}</h1>
        </header>

        @if (filled($page->body))
            <div class="prose prose-zinc dark:prose-invert max-w-none">
                {!! $page->body !!}
            </div>
        @endif
    </article>
</x-layouts::public>
