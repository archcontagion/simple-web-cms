<x-layouts::app :title="$pluralHeading">
    <section class="w-full max-w-4xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $pluralHeading }}</flux:heading>
                <flux:subheading>{{ __('Filter options shown above gallery pages.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" :href="route($routeNamePrefix.'.create')">
                {{ __('Add :item', ['item' => $singularHeading]) }}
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
                        @foreach (config('cms.supported_locales') as $locale)
                            <th class="px-4 py-3 font-medium">{{ __('Name') }} ({{ strtoupper($locale) }})</th>
                        @endforeach
                        <th class="px-4 py-3 font-medium">{{ __('Slug') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Order') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Artworks') }}</th>
                        <th class="px-4 py-3 text-end font-medium">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($filterOptions as $filterOption)
                        <tr>
                            @foreach (config('cms.supported_locales') as $locale)
                                <td class="px-4 py-3">{{ $filterOption->getTranslation('name', $locale, false) ?: '—' }}</td>
                            @endforeach
                            <td class="px-4 py-3 text-zinc-500">{{ $filterOption->slug }}</td>
                            <td class="px-4 py-3">{{ $filterOption->sort_order }}</td>
                            <td class="px-4 py-3">{{ $filterOption->artworks_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button size="sm" variant="ghost" :href="route($routeNamePrefix.'.edit', $filterOption->id)">
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <form
                                        method="POST"
                                        action="{{ route($routeNamePrefix.'.destroy', $filterOption->id) }}"
                                        x-data
                                        x-on:submit="if (! confirm(@js(__('Delete “:name”? Artworks using it keep existing without it.', ['name' => $filterOption->name])))) $event.preventDefault()"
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
                            <td colspan="{{ count(config('cms.supported_locales')) + 4 }}" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('Nothing here yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts::app>
