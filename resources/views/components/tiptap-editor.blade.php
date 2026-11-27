@props([
    'content' => '',
    'label' => null,
    'name' => 'body',
])

<div {{ $attributes->class('space-y-2') }}>
    @if ($label)
        <flux:label>{{ $label }}</flux:label>
    @endif

    <div
        x-data="tiptapEditor(@js(old($name, $content)))"
        class="overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900"
    >
        <input type="hidden" name="{{ $name }}" x-model="content" />

        <div class="flex flex-wrap gap-1 border-b border-zinc-200 p-2 dark:border-zinc-700">
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleBold')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('bold') }"
            >
                {{ __('Bold') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleItalic')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('italic') }"
            >
                {{ __('Italic') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleHeading', { level: 2 })"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('heading', { level: 2 }) }"
            >
                {{ __('H2') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleHeading', { level: 3 })"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('heading', { level: 3 }) }"
            >
                {{ __('H3') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleBulletList')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('bulletList') }"
            >
                {{ __('List') }}
            </flux:button>
            <flux:button
                type="button"
                size="sm"
                variant="ghost"
                x-on:click="command('toggleOrderedList')"
                x-bind:class="{ 'bg-zinc-100 dark:bg-zinc-800': isActive('orderedList') }"
            >
                {{ __('Ordered') }}
            </flux:button>
            <flux:button type="button" size="sm" variant="ghost" x-on:click="command('undo')">
                {{ __('Undo') }}
            </flux:button>
            <flux:button type="button" size="sm" variant="ghost" x-on:click="command('redo')">
                {{ __('Redo') }}
            </flux:button>
        </div>

        <div x-ref="editor"></div>
    </div>

    @error($name)
        <flux:error name="{{ $name }}" />
    @enderror
</div>
