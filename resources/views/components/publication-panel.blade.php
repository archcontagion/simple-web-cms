{{--
    Publishing status of a page, post or artwork on its edit form: the state badge, the
    fields with unpublished changes, and the preview / publish / discard / unpublish
    actions. Each action is its own small form, so it must sit outside the edit <form>.

    $content: the saved (live) model using App\Models\Concerns\HasPendingChanges.
    $fieldLabels: attribute name => label, used to list the changed fields.
    $actionRoutes: route names for 'publish', 'unpublish', 'discard', 'preview'; all take $routeParameters.
--}}
@props([
    'content',
    'fieldLabels',
    'actionRoutes',
    'routeParameters',
])

@php
    $publicationState = $content->publicationState();
    $changedFieldNames = array_map(
        fn (array $changedAttribute): string => ($fieldLabels[$changedAttribute['attribute']] ?? $changedAttribute['attribute'])
            .($changedAttribute['locale'] !== null ? ' ('.strtoupper($changedAttribute['locale']).')' : ''),
        $content->changedAttributes(),
    );
@endphp

<div class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        <div class="flex items-center gap-2">
            <flux:badge size="sm" :color="$publicationState->badgeColor()">{{ $publicationState->label() }}</flux:badge>
            <span class="text-sm text-zinc-600 dark:text-zinc-400">
                @switch($publicationState)
                    @case(\App\Enums\PublicationState::Draft)
                        {{ __('Not visible on the site. Publish to put it online.') }}
                        @break
                    @case(\App\Enums\PublicationState::Modified)
                        {{ __('Visitors still see the published version. Your saved changes go live when you publish them.') }}
                        @break
                    @default
                        {{ __('Online. Saving changes keeps them unpublished until you publish them.') }}
                @endswitch
            </span>
        </div>

        @if ($changedFieldNames !== [])
            <p class="text-sm">
                <span class="font-medium">{{ __('Unpublished changes:') }}</span>
                {{ implode(', ', $changedFieldNames) }}
            </p>
        @endif

        @error('publication')
            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <flux:button size="sm" variant="ghost" icon="eye" :href="route($actionRoutes['preview'], $routeParameters)" target="_blank">
            {{ __('Preview') }}
        </flux:button>

        @if ($publicationState !== \App\Enums\PublicationState::Published)
            <form method="POST" action="{{ route($actionRoutes['publish'], $routeParameters) }}">
                @csrf
                <flux:button size="sm" variant="primary" type="submit" icon="arrow-up-tray" class="cursor-pointer">
                    {{ $publicationState === \App\Enums\PublicationState::Modified ? __('Publish changes') : __('Publish') }}
                </flux:button>
            </form>
        @endif

        @if ($publicationState === \App\Enums\PublicationState::Modified)
            <form
                method="POST"
                action="{{ route($actionRoutes['discard'], $routeParameters) }}"
                x-data
                x-on:submit="if (! confirm(@js(__('Discard all unpublished changes? The form returns to the published version.')))) $event.preventDefault()"
            >
                @csrf
                @method('DELETE')
                <flux:button size="sm" variant="ghost" type="submit" icon="arrow-uturn-left" class="cursor-pointer">{{ __('Discard changes') }}</flux:button>
            </form>
        @endif

        @if ($publicationState !== \App\Enums\PublicationState::Draft)
            <form
                method="POST"
                action="{{ route($actionRoutes['unpublish'], $routeParameters) }}"
                x-data
                x-on:submit="if (! confirm(@js(__('Take this offline? It becomes a draft and keeps your latest changes.')))) $event.preventDefault()"
            >
                @csrf
                <flux:button size="sm" variant="ghost" type="submit" icon="eye-slash" class="cursor-pointer">{{ __('Unpublish') }}</flux:button>
            </form>
        @endif
    </div>
</div>
