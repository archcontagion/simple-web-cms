{{--
    Editor for one menu (header or footer); behaviour in resources/js/navigation-editor.js.
    Changes stay in the browser until Save submits the whole menu. Saving stores an
    unpublished draft ($draftChanges lists how it differs from the live menu); visitors see
    it only after publishing.
--}}
@php
    $errorBag = $errors->getBag($location->value);

    // After a failed update, start from what was submitted so no edits are lost.
    $submittedNavigation = old('menu_location') === $location->value ? json_decode((string) old('navigation'), true) : null;
    $initialItems = is_array($submittedNavigation) ? $submittedNavigation : $savedItems;

    $formId = 'navigation-form-'.$location->value;
    $textInputClasses = 'block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm shadow-xs dark:border-zinc-600 dark:bg-zinc-800';
    $iconButtonClasses = 'inline-flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-md text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-700 dark:hover:text-white';
    $dragHandleClasses = 'inline-flex size-8 shrink-0 cursor-grab items-center justify-center rounded-md text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 active:cursor-grabbing dark:hover:bg-zinc-700 dark:hover:text-zinc-200';
@endphp

<div
    class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700"
    x-data="navigationEditor({
        savedItems: @js($savedItems),
        initialItems: @js($initialItems),
        pages: @js((object) $editorPages),
        locales: @js($supportedLocales),
        primaryLocale: @js($primaryLocale),
    })"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <flux:heading size="lg">{{ $location->label() }}</flux:heading>
            <flux:badge size="sm" color="amber" x-show="hasUnsavedChanges" x-cloak>{{ __('Unsaved changes') }}</flux:badge>
        </div>

        <form id="{{ $formId }}" method="POST" action="{{ route('navigation.update', $location->value) }}" x-on:submit="prepareSubmit($event)" data-unsaved-changes-guard>
            @csrf
            @method('PUT')
            <input type="hidden" name="menu_location" value="{{ $location->value }}">
            <input type="hidden" name="navigation" x-ref="navigationField" x-bind:value="JSON.stringify(submittedItems())">

            <div class="flex flex-wrap gap-2">
                <flux:button variant="filled" type="submit" class="cursor-pointer">{{ __('Save') }}</flux:button>
                <flux:button variant="primary" type="submit" name="publish" value="1" class="cursor-pointer hover:bg-zinc-600! dark:hover:bg-zinc-300!">
                    {{ __('Save & publish') }}
                </flux:button>
            </div>
        </form>
    </div>

    @if ($draftChanges !== [])
        <div class="space-y-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm dark:border-amber-700 dark:bg-amber-950/40">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <flux:badge size="sm" color="amber">{{ \App\Enums\PublicationState::Modified->label() }}</flux:badge>
                    <span>{{ __('Visitors still see the published menu.') }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('home', ['navigation-preview' => 1])" target="_blank">{{ __('Preview') }}</flux:button>
                    <form method="POST" action="{{ route('navigation.publish', $location->value) }}">
                        @csrf
                        <flux:button size="sm" variant="primary" type="submit" icon="arrow-up-tray" class="cursor-pointer">{{ __('Publish changes') }}</flux:button>
                    </form>
                    <form
                        method="POST"
                        action="{{ route('navigation.discard-draft', $location->value) }}"
                        x-on:submit="if (! confirm(@js(__('Discard all unpublished changes of this menu?')))) $event.preventDefault()"
                    >
                        @csrf
                        @method('DELETE')
                        <flux:button size="sm" variant="ghost" type="submit" icon="arrow-uturn-left" class="cursor-pointer">{{ __('Discard changes') }}</flux:button>
                    </form>
                </div>
            </div>

            <ul class="list-disc ps-5 text-zinc-700 dark:text-zinc-300">
                @foreach ($draftChanges as $draftChange)
                    <li>{{ $draftChange }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($errorBag->any())
        <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('The :menu was not saved.', ['menu' => strtolower($location->label())]) }}</flux:callout.heading>
            <flux:callout.text>
                <ul class="list-disc ps-4">
                    @foreach ($errorBag->unique() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </flux:callout.text>
        </flux:callout>
    @endif

    {{-- Links. Each link and its subpages form one group that is dragged by its handle. --}}
    <p class="text-sm text-zinc-500" x-show="items.length === 0">{{ __('No links yet.') }}</p>

    <ul
        class="space-y-2"
        x-sort="moveItem($item, $position)"
        x-sort:config="{ handle: '[data-navigation-group-handle]', draggable: '[data-navigation-group]' }"
    >
        <template x-for="item in items" :key="item.key + ':' + listVersion">
            <li
                data-navigation-group
                x-sort:item="item.key"
                class="rounded-lg border border-zinc-200 bg-white dark:border-zinc-600 dark:bg-zinc-900"
            >
                <div class="flex items-center gap-2 px-2 py-2">
                    <button type="button" data-navigation-group-handle class="{{ $dragHandleClasses }}" title="{{ __('Drag to reorder') }}" aria-label="{{ __('Drag to reorder') }}">
                        <flux:icon.bars-3 variant="mini" />
                    </button>

                    <div class="min-w-0 flex-1" x-bind:class="! item.is_visible && 'opacity-50'">
                        <div class="flex items-center gap-2">
                            <span class="truncate text-sm font-medium" x-text="displayTitle(item)"></span>
                            <flux:badge size="sm" x-show="item.link_type === 'page' && isDraftPage(item.page_id)">{{ __('Draft') }}</flux:badge>
                        </div>
                        <div class="truncate text-xs text-zinc-500" x-text="linkTarget(item)"></div>
                    </div>

                    <button
                        type="button"
                        class="{{ $iconButtonClasses }}"
                        x-on:click="item.is_visible = ! item.is_visible"
                        x-bind:title="item.is_visible ? @js(__('Visible – click to hide')) : @js(__('Hidden – click to show'))"
                        x-bind:aria-pressed="(! item.is_visible).toString()"
                        aria-label="{{ __('Hide from navigation') }}"
                    >
                        <flux:icon.eye variant="mini" x-show="item.is_visible" />
                        <flux:icon.eye-slash variant="mini" x-show="! item.is_visible" x-cloak />
                    </button>
                    <button
                        type="button"
                        class="{{ $iconButtonClasses }}"
                        x-on:click="toggleEditing(item)"
                        x-bind:aria-expanded="(editingKey === item.key).toString()"
                        title="{{ __('Edit') }}"
                        aria-label="{{ __('Edit') }}"
                    >
                        <flux:icon.pencil-square variant="mini" />
                    </button>
                    <button
                        type="button"
                        class="{{ $iconButtonClasses }} hover:text-red-600! dark:hover:text-red-400!"
                        x-on:click="removeLink(item)"
                        title="{{ __('Remove') }}"
                        aria-label="{{ __('Remove') }}"
                    >
                        <flux:icon.trash variant="mini" />
                    </button>
                </div>

                {{-- Inline editing of title and target. --}}
                <div class="grid gap-3 border-t border-zinc-200 p-3 dark:border-zinc-600" x-show="editingKey === item.key" x-cloak>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <template x-for="locale in locales" :key="locale">
                            <label class="grid gap-1 text-xs font-medium">
                                <span x-text="@js(__('Title')) + ' (' + locale.toUpperCase() + ')'"></span>
                                <input
                                    type="text"
                                    maxlength="100"
                                    class="{{ $textInputClasses }}"
                                    x-model="item.title[locale]"
                                    x-bind:placeholder="item.link_type === 'page' ? pageTitle(item.page_id) : ''"
                                >
                            </label>
                        </template>
                    </div>

                    <label class="grid gap-1 text-xs font-medium" x-show="item.link_type === 'page'">
                        <span>{{ __('Page') }}</span>
                        <select class="select-with-chevron {{ $textInputClasses }}" x-model="item.page_id" x-on:change="changePage(item)">
                            @foreach ($editorPages as $pageId => $editorPage)
                                <option value="{{ $pageId }}">{{ $editorPage['title'] }}{{ $editorPage['isDraft'] ? ' ('.__('Draft').')' : '' }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="grid gap-1 text-xs font-medium" x-show="item.link_type === 'url'">
                        <span>{{ __('URL') }}</span>
                        <input type="text" class="{{ $textInputClasses }}" x-model.trim="item.url" placeholder="https://">
                    </label>
                </div>

                {{-- Subpages of the linked page; reordered within the group only. --}}
                <ul
                    class="space-y-1 border-t border-zinc-200 py-2 ps-10 pe-2 dark:border-zinc-600"
                    x-show="item.link_type === 'page' && item.children.length > 0"
                    x-sort="moveChild(item, $item, $position)"
                    x-sort:config="{ handle: '[data-navigation-subitem-handle]', draggable: '[data-navigation-subitem]' }"
                >
                    <template x-for="child in item.children" :key="child.page_id + ':' + listVersion">
                        <li data-navigation-subitem x-sort:item="child.page_id" class="flex items-center gap-2 rounded-md bg-zinc-50 px-1 py-1 dark:bg-zinc-800">
                            <button type="button" data-navigation-subitem-handle class="{{ $dragHandleClasses }}" title="{{ __('Drag to reorder') }}" aria-label="{{ __('Drag to reorder') }}">
                                <flux:icon.bars-2 variant="micro" />
                            </button>

                            <div class="flex min-w-0 flex-1 items-center gap-2" x-bind:class="(! child.is_visible || ! item.is_visible) && 'opacity-50'">
                                <span class="truncate text-sm" x-text="pageTitle(child.page_id)"></span>
                                <flux:badge size="sm" x-show="isDraftPage(child.page_id)">{{ __('Draft') }}</flux:badge>
                            </div>

                            <button
                                type="button"
                                class="{{ $iconButtonClasses }}"
                                x-on:click="child.is_visible = ! child.is_visible"
                                x-bind:title="child.is_visible ? @js(__('Visible – click to hide')) : @js(__('Hidden – click to show'))"
                                x-bind:aria-pressed="(! child.is_visible).toString()"
                                aria-label="{{ __('Hide from navigation') }}"
                            >
                                <flux:icon.eye variant="mini" x-show="child.is_visible" />
                                <flux:icon.eye-slash variant="mini" x-show="! child.is_visible" x-cloak />
                            </button>
                        </li>
                    </template>
                </ul>
            </li>
        </template>
    </ul>

    {{-- Add a link. These fields have no name, so they are never submitted themselves. --}}
    <div class="space-y-3 rounded-lg border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
        <flux:heading size="sm">{{ __('Add link') }}</flux:heading>

        <div class="flex gap-4 text-sm">
            <label class="flex cursor-pointer items-center gap-2">
                <input type="radio" value="page" x-model="newLink.link_type" class="cursor-pointer">
                {{ __('Internal page') }}
            </label>
            <label class="flex cursor-pointer items-center gap-2">
                <input type="radio" value="url" x-model="newLink.link_type" class="cursor-pointer">
                {{ __('External link') }}
            </label>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <template x-for="locale in locales" :key="locale">
                <label class="grid gap-1 text-xs font-medium">
                    <span x-text="@js(__('Title')) + ' (' + locale.toUpperCase() + ')'"></span>
                    <input
                        type="text"
                        maxlength="100"
                        class="{{ $textInputClasses }}"
                        x-model="newLink.title[locale]"
                        x-bind:placeholder="newLink.link_type === 'page' ? @js(__('Page title')) : ''"
                    >
                </label>
            </template>
        </div>

        <label class="grid gap-1 text-xs font-medium" x-show="newLink.link_type === 'page'">
            <span>{{ __('Page') }}</span>
            <select class="select-with-chevron {{ $textInputClasses }}" x-model="newLink.page_id">
                <option value="">{{ __('Choose a page…') }}</option>
                @foreach ($editorPages as $pageId => $editorPage)
                    <option value="{{ $pageId }}">{{ $editorPage['title'] }}{{ $editorPage['isDraft'] ? ' ('.__('Draft').')' : '' }}</option>
                @endforeach
            </select>
        </label>

        <label class="grid gap-1 text-xs font-medium" x-show="newLink.link_type === 'url'" x-cloak>
            <span>{{ __('URL') }}</span>
            <input type="text" class="{{ $textInputClasses }}" x-model="newLink.url" placeholder="https://" x-on:keydown.enter.prevent="addLink()">
        </label>

        <div class="flex items-center gap-3">
            <flux:button type="button" icon="plus" size="sm" class="cursor-pointer" x-on:click="addLink()">{{ __('Add link') }}</flux:button>
            <span class="text-sm text-red-600 dark:text-red-400" x-show="newLinkError !== ''" x-text="newLinkError"></span>
        </div>
    </div>
</div>
