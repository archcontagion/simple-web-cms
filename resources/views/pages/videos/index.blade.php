<x-layouts::app :title="__('Videos')">
    <section class="w-full space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Videos') }}: {{ $page->title }}</flux:heading>
                <flux:subheading>
                    <flux:link :href="route('pages.index')">{{ __('Pages') }}</flux:link>
                    @if ($page->isPublished())
                        · <flux:link :href="$page->publicUrl()" target="_blank">{{ __('View video gallery') }}</flux:link>
                    @endif
                </flux:subheading>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button variant="filled" icon="folder-plus" :href="route('pages.video-groups.create', $page)">
                    {{ __('Add group') }}
                </flux:button>
                <flux:button variant="primary" :href="route('pages.videos.create', $page)">
                    {{ __('Add video') }}
                </flux:button>
            </div>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">{{ session('status') }}</flux:callout>
        @endif

        <flux:text class="text-sm">
            {{ __('Videos without a group are shown first. Order and groups apply immediately; video texts and group changes of published videos go live when published.') }}
        </flux:text>

        @foreach ($sections as $section)
            @php
                $videoGroup = $section['group'];
                $sectionVideos = $section['videos'];
            @endphp

            {{-- The "no group" section is only listed while it has videos. --}}
            @continue($videoGroup === null && $sectionVideos->isEmpty())

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        @if ($videoGroup !== null)
                            {{-- Group order applies immediately. $sections[0] is always the "no group" section, so the first group is at index 1. --}}
                            <div class="flex gap-1">
                                @foreach (['up' => 'chevron-up', 'down' => 'chevron-down'] as $direction => $icon)
                                    <form method="POST" action="{{ route('pages.video-groups.move', [$page, $videoGroup, $direction]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            type="submit"
                                            :icon="$icon"
                                            :disabled="($direction === 'up' && $loop->parent->index === 1) || ($direction === 'down' && $loop->parent->last)"
                                            :aria-label="$direction === 'up' ? __('Move group up') : __('Move group down')"
                                        />
                                    </form>
                                @endforeach
                            </div>
                            <flux:heading size="lg">{{ $videoGroup->title }}</flux:heading>
                        @else
                            <flux:heading size="lg" class="text-zinc-500">{{ __('No group') }}</flux:heading>
                        @endif
                        <flux:badge size="sm">{{ $sectionVideos->count() }}</flux:badge>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <flux:button size="sm" variant="ghost" icon="plus" :href="route('pages.videos.create', $videoGroup !== null ? [$page, 'group' => $videoGroup->id] : [$page])">
                            {{ __('Add video') }}
                        </flux:button>
                        @if ($videoGroup !== null)
                            <flux:button size="sm" variant="ghost" icon="pencil" :href="route('pages.video-groups.edit', [$page, $videoGroup])">{{ __('Rename') }}</flux:button>
                            <form
                                method="POST"
                                action="{{ route('pages.video-groups.destroy', [$page, $videoGroup]) }}"
                                x-data
                                x-on:submit="if (! confirm(@js(__('Delete the group “:title”? Its videos are kept and become ungrouped.', ['title' => $videoGroup->title])))) $event.preventDefault()"
                            >
                                @csrf
                                @method('DELETE')
                                <flux:button size="sm" variant="ghost" type="submit" icon="trash">{{ __('Delete group') }}</flux:button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
                            <tr>
                                <th class="w-20 px-4 py-3 font-medium">{{ __('Order') }}</th>
                                <th class="w-32 px-4 py-3 font-medium">{{ __('Thumbnail') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Platform') }}</th>
                                <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-end font-medium">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($sectionVideos as $video)
                                <tr>
                                    <td class="px-4 py-2">
                                        {{-- Order within the group; applies immediately. --}}
                                        <div class="flex gap-1">
                                            @foreach (['up' => 'chevron-up', 'down' => 'chevron-down'] as $direction => $icon)
                                                <form method="POST" action="{{ route('pages.videos.move', [$page, $video, $direction]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <flux:button
                                                        size="xs"
                                                        variant="ghost"
                                                        type="submit"
                                                        :icon="$icon"
                                                        :disabled="($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last)"
                                                        :aria-label="$direction === 'up' ? __('Move up') : __('Move down')"
                                                    />
                                                </form>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-2">
                                        <img src="{{ $video->thumbnailUrl() }}" alt="" class="aspect-video w-28 rounded object-cover" loading="lazy" />
                                    </td>
                                    <td class="px-4 py-3">{{ $video->title }}</td>
                                    <td class="px-4 py-3">{{ $video->platform->label() }}</td>
                                    <td class="px-4 py-3">
                                        <flux:badge size="sm" :color="$video->publicationState()->badgeColor()">{{ $video->publicationState()->label() }}</flux:badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-2">
                                            <flux:button size="sm" variant="ghost" :href="route('pages.videos.edit', [$page, $video])">{{ __('Edit') }}</flux:button>
                                            <form
                                                method="POST"
                                                action="{{ route('pages.videos.destroy', [$page, $video]) }}"
                                                x-data
                                                x-on:submit="if (! confirm(@js(__('Delete “:title”?', ['title' => $video->title])))) $event.preventDefault()"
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
                                    <td colspan="6" class="px-4 py-6 text-center text-zinc-500">{{ __('No videos in this group yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        @if (count($sections) === 1 && $sections[0]['videos']->isEmpty())
            <flux:text>{{ __('No videos yet. Add a video, or start with a group.') }}</flux:text>
        @endif
    </section>
</x-layouts::app>
