<x-layouts::public :title="$page->title" :description="\App\Support\MetaText::fromHtml($page->body)">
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
