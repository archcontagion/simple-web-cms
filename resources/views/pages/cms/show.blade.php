<x-layouts::public :title="$page->title">
    <article class="space-y-6">
        <header>
            <h1 class="text-3xl font-semibold tracking-tight">{{ $page->title }}</h1>
        </header>

        <div class="prose prose-zinc dark:prose-invert max-w-none">
            {!! $page->body !!}
        </div>
    </article>
</x-layouts::public>
