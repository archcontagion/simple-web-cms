<x-layouts::public
    :title="$page->seoTitleOr($page->title)"
    :description="$page->metaDescriptionOr(\App\Support\MetaText::fromHtml($page->body))"
    :image="$page->shareImageUrlOr(null)"
    :noindex="$page->noindex"
>
    <article class="space-y-8">
        <header class="space-y-4">
            <h1 class="text-fluid-3xl font-semibold tracking-tight">{{ $page->title }}</h1>

            @if (filled($page->body))
                <div class="prose prose-zinc dark:prose-invert max-w-none">
                    {!! $page->body !!}
                </div>
            @endif
        </header>

        {{-- Table of contents of all posts; entries on other list pages open that page at the post. --}}
        @if ($tableOfContents !== [])
            <details id="contents" open class="scroll-mt-6 rounded-lg border border-zinc-200 px-4 py-3 dark:border-zinc-700">
                <summary class="cursor-pointer font-semibold">
                    {{ __('Contents') }} <span class="font-normal text-zinc-500">({{ count($tableOfContents) }})</span>
                </summary>

                <nav aria-label="{{ __('Contents') }}" class="mt-3">
                    <ol class="gap-x-6 text-sm sm:columns-2 lg:columns-3">
                        @foreach ($tableOfContents as $contentsEntry)
                            <li class="break-inside-avoid py-0.5">
                                <a href="{{ $contentsEntry['url'] }}" class="text-zinc-700 underline-offset-4 hover:text-zinc-950 hover:underline dark:text-zinc-300 dark:hover:text-white">
                                    {{ $contentsEntry['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </nav>
            </details>
        @endif

        @forelse ($posts as $post)
            <section id="{{ \App\Models\Post::anchorFor($post->slug) }}" class="scroll-mt-6 space-y-2 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <h2 class="text-fluid-xl font-semibold">
                    <a href="{{ $post->setRelation('page', $page)->publicUrl() }}" class="underline-offset-4 hover:underline">
                        {{ $post->title }}
                    </a>
                </h2>
                <time datetime="{{ $post->published_at?->toDateString() }}" class="block text-sm text-zinc-500">
                    {{ $post->published_at?->locale(app()->getLocale())->isoFormat('LL') }}
                </time>
                <p class="text-zinc-700 dark:text-zinc-300">{{ $post->excerpt() }}</p>
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <a href="{{ $post->publicUrl() }}" class="underline-offset-4 hover:underline">
                        {{ __('Read more') }} →
                    </a>
                    <a href="#contents" class="text-zinc-500 underline-offset-4 hover:text-zinc-900 hover:underline dark:hover:text-zinc-100">
                        ↑ {{ __('Back to contents') }}
                    </a>
                </div>
            </section>
        @empty
            <p class="text-zinc-500">{{ __('No posts yet.') }}</p>
        @endforelse

        {{ $posts->links() }}
    </article>
</x-layouts::public>
