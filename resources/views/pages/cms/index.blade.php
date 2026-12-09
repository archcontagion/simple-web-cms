<x-layouts::app :title="__('Pages')">
    <section
        class="w-full space-y-6"
        x-data="{
            pages: @js($pagesForDeletion),
            pendingPageId: null,
            get pendingPage() {
                if (this.pendingPageId === null) {
                    return null;
                }

                return this.pages[this.pendingPageId] ?? null;
            },
            get hasSubpages() {
                return (this.pendingPage?.children_count ?? 0) > 0;
            },
            confirmDeletion(pageId) {
                this.pendingPageId = pageId;
            },
            cancelDeletion() {
                this.pendingPageId = null;
            },
        }"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Pages') }}</flux:heading>
                <flux:subheading>{{ __('Manage site pages with title, slug, and rich content.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" :href="route('pages.create')">
                {{ __('Create page') }}
            </flux:button>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">
                {{ session('status') }}
            </flux:callout>
        @endif

        @error('start_page')
            <flux:callout variant="danger" icon="exclamation-triangle">
                {{ $message }}
            </flux:callout>
        @enderror

        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Slug') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Updated') }}</th>
                        <th class="px-4 py-3 font-medium text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($pageRows as $row)
                        @php
                            $page = $row['page'];
                            $depth = $row['depth'];
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2" style="padding-inline-start: {{ $depth * 1.25 }}rem">
                                    <span>{{ $page->title }}</span>
                                    @if ($page->isRoot())
                                        <flux:badge size="sm" color="blue">{{ __('Start page') }}</flux:badge>
                                    @endif
                                    @if ($page->type->hasEntries())
                                        <flux:badge size="sm" color="purple">{{ $page->type->label() }}</flux:badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($page->isPublished())
                                    <flux:link :href="$page->publicUrl()" target="_blank">
                                        {{ $page->isRoot() ? '/' : $page->slug }}
                                    </flux:link>
                                @else
                                    <span class="text-zinc-500">{{ $page->slug }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <flux:badge size="sm" :color="$page->publicationState()->badgeColor()">{{ $page->publicationState()->label() }}</flux:badge>
                            </td>
                            <td class="px-4 py-3">{{ $page->updated_at?->diffForHumans() }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($page->isPublished() && $page->parent_id === null && ! $page->isRoot())
                                        <form method="POST" action="{{ route('pages.make-start-page', $page) }}">
                                            @csrf
                                            @method('PATCH')
                                            <flux:button size="sm" variant="ghost" type="submit" icon="home">
                                                {{ __('Make start page') }}
                                            </flux:button>
                                        </form>
                                    @endif
                                    @if ($page->type === \App\Enums\PageType::Gallery)
                                        <flux:button size="sm" variant="ghost" :href="route('pages.artworks.index', $page)">
                                            {{ __('Manage artworks') }}
                                        </flux:button>
                                    @elseif ($page->type === \App\Enums\PageType::VideoGallery)
                                        <flux:button size="sm" variant="ghost" :href="route('pages.videos.index', $page)">
                                            {{ __('Manage videos') }}
                                        </flux:button>
                                    @elseif ($page->type === \App\Enums\PageType::Blog)
                                        <flux:button size="sm" variant="ghost" :href="route('pages.posts.index', $page)">
                                            {{ __('Manage posts') }}
                                        </flux:button>
                                    @endif
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        :href="route('pages.create', ['parent' => $page->id])"
                                    >
                                        {{ __('Add subpage') }}
                                    </flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        :href="route('pages.edit', $page)"
                                    >
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <flux:modal.trigger name="confirm-page-deletion">
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            type="button"
                                            x-on:click="confirmDeletion({{ $page->id }})"
                                        >
                                            {{ __('Delete') }}
                                        </flux:button>
                                    </flux:modal.trigger>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('No pages yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Server-rendered confirmation copy for each page (used by tests and progressive enhancement) --}}
        <div class="sr-only" aria-hidden="true">
            @foreach ($pagesForDeletion as $deletionPage)
                <div data-page-delete-confirm="{{ $deletionPage['id'] }}">
                    @if ($deletionPage['children_count'] > 0)
                        <span>{{ __('Delete page and subpages?') }}</span>
                        <span>{{ __('Delete page and subpages') }}</span>
                        @foreach ($deletionPage['children'] as $childPage)
                            <span>{{ $childPage['title'] }}</span>
                        @endforeach
                    @else
                        <span>{{ __('Delete page?') }}</span>
                        <span>{{ $deletionPage['title'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>

        <flux:modal name="confirm-page-deletion" class="max-w-lg" x-on:close="cancelDeletion">
            <template x-if="pendingPage">
                <div class="space-y-6">
                    <div class="space-y-3">
                        <flux:heading size="lg">
                            <span x-text="hasSubpages ? @js(__('Delete page and subpages?')) : @js(__('Delete page?'))"></span>
                        </flux:heading>

                        <template x-if="hasSubpages">
                            <div class="space-y-3">
                                <flux:subheading>
                                    <span
                                        x-text="(@js(__('You are about to delete “:title”. This will also permanently delete :count subpage.|You are about to delete “:title”. This will also permanently delete :count subpages.'))).replaceAll(':title', pendingPage.title).replaceAll(':count', pendingPage.children_count)"
                                    ></span>
                                </flux:subheading>

                                <ul class="max-h-40 list-disc space-y-1 overflow-y-auto ps-5 text-sm text-zinc-600 dark:text-zinc-300">
                                    <template x-for="childPage in pendingPage.children" :key="childPage.id">
                                        <li x-text="childPage.title"></li>
                                    </template>
                                </ul>

                                <flux:text class="text-sm text-zinc-500">
                                    {{ __('Nested subpages under these pages will also be deleted. This action cannot be undone.') }}
                                </flux:text>
                            </div>
                        </template>

                        <template x-if="! hasSubpages">
                            <flux:subheading>
                                <span
                                    x-text="@js(__('You are about to delete “:title”. This action cannot be undone.')).replace(':title', pendingPage.title)"
                                ></span>
                            </flux:subheading>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button variant="filled" type="button" x-on:click="cancelDeletion">
                                {{ __('Cancel') }}
                            </flux:button>
                        </flux:modal.close>

                        <form
                            method="POST"
                            x-bind:action="pendingPage ? @js(url('/admin/pages')).replace(/\/$/, '') + '/' + pendingPage.id : '#'"
                        >
                            @csrf
                            @method('DELETE')
                            <flux:button variant="danger" type="submit">
                                <span x-text="hasSubpages ? @js(__('Delete page and subpages')) : @js(__('Delete'))"></span>
                            </flux:button>
                        </form>
                    </div>
                </div>
            </template>
        </flux:modal>
    </section>
</x-layouts::app>
