<x-layouts::app :title="__('Posts')">
    <section class="w-full space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Posts') }}: {{ $page->title }}</flux:heading>
                <flux:subheading>
                    <flux:link :href="route('pages.index')">{{ __('Pages') }}</flux:link>
                    @if ($page->isPublished())
                        · <flux:link :href="$page->publicUrl()" target="_blank">{{ __('View blog') }}</flux:link>
                    @endif
                </flux:subheading>
            </div>

            <flux:button variant="primary" :href="route('pages.posts.create', $page)">
                {{ __('Add post') }}
            </flux:button>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">
                {{ session('status') }}
            </flux:callout>
        @endif

        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Published') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-end font-medium">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($posts as $post)
                        <tr>
                            <td class="px-4 py-3">{{ $post->title }}</td>
                            <td class="px-4 py-3">{{ $post->published_at?->isoFormat('LL') ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <flux:badge size="sm" :color="$post->isPublished() ? 'green' : 'zinc'">
                                    {{ $post->status->label() }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button size="sm" variant="ghost" :href="route('pages.posts.edit', [$page, $post])">
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <form
                                        method="POST"
                                        action="{{ route('pages.posts.destroy', [$page, $post]) }}"
                                        x-data
                                        x-on:submit="if (! confirm(@js(__('Delete “:title”?', ['title' => $post->title])))) $event.preventDefault()"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <flux:button size="sm" variant="danger" type="submit">{{ __('Delete') }}</flux:button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('No posts yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts::app>
