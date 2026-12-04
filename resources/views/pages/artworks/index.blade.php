<x-layouts::app :title="__('Artworks')">
    <section class="w-full space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Artworks') }}: {{ $page->title }}</flux:heading>
                <flux:subheading>
                    <flux:link :href="route('pages.index')">{{ __('Pages') }}</flux:link>
                    @if ($page->isPublished())
                        · <flux:link :href="$page->publicUrl()" target="_blank">{{ __('View gallery') }}</flux:link>
                    @endif
                </flux:subheading>
            </div>

            <flux:button variant="primary" :href="route('pages.artworks.create', $page)">
                {{ __('Add artwork') }}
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
                        <th class="w-20 px-4 py-3 font-medium">{{ __('Image') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Category') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Medium') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Year') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-end font-medium">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($artworks as $artwork)
                        <tr>
                            <td class="px-4 py-2">
                                <img
                                    src="{{ $artwork->imageUrl(\App\Models\Artwork::THUMBNAIL_CONVERSION) }}"
                                    alt=""
                                    class="h-14 w-14 rounded object-contain"
                                    loading="lazy"
                                />
                            </td>
                            <td class="px-4 py-3">{{ $artwork->title }}</td>
                            <td class="px-4 py-3">{{ $artwork->category?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $artwork->artworkMedium?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $artwork->year() ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <flux:badge size="sm" :color="$artwork->isPublished() ? 'green' : 'zinc'">
                                    {{ $artwork->status->label() }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button size="sm" variant="ghost" :href="route('pages.artworks.edit', [$page, $artwork])">
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <form
                                        method="POST"
                                        action="{{ route('pages.artworks.destroy', [$page, $artwork]) }}"
                                        x-data
                                        x-on:submit="if (! confirm(@js(__('Delete “:title” and its image?', ['title' => $artwork->title])))) $event.preventDefault()"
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
                            <td colspan="7" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('No artworks yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts::app>
