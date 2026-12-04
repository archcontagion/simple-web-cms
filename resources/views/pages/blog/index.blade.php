<x-layouts::public :title="$page->title" :description="\App\Support\MetaText::fromHtml($page->body)">
    <article class="space-y-8">
        <header class="space-y-4">
            <h1 class="text-3xl font-semibold tracking-tight">{{ $page->title }}</h1>

            @if (filled($page->body))
                <div class="prose prose-zinc dark:prose-invert max-w-none">
                    {!! $page->body !!}
                </div>
            @endif
        </header>

        @forelse ($posts as $post)
            <section class="space-y-2 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <h2 class="text-xl font-semibold">
                    <a href="{{ $post->setRelation('page', $page)->publicUrl() }}" class="underline-offset-4 hover:underline">
                        {{ $post->title }}
                    </a>
                </h2>
                <time datetime="{{ $post->published_at?->toDateString() }}" class="block text-sm text-zinc-500">
                    {{ $post->published_at?->locale(app()->getLocale())->isoFormat('LL') }}
                </time>
                <p class="text-zinc-700 dark:text-zinc-300">{{ $post->excerpt() }}</p>
                <a href="{{ $post->publicUrl() }}" class="text-sm underline-offset-4 hover:underline">
                    {{ __('Read more') }} →
                </a>
            </section>
        @empty
            <p class="text-zinc-500">{{ __('No posts yet.') }}</p>
        @endforelse

        {{ $posts->links() }}
    </article>
</x-layouts::public>
