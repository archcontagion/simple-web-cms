<x-layouts::app :title="__('Dashboard')">
    <section class="w-full space-y-6">
        <div>
            <flux:heading size="xl">{{ __('Dashboard') }}</flux:heading>
            <flux:subheading>{{ __('Links shown in the header and footer of the public site.') }}</flux:subheading>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle">
                {{ session('status') }}
            </flux:callout>
        @endif

        <div class="grid gap-6 xl:grid-cols-2">
            @foreach ($menus as $menu)
                @include('pages.navigation._editor', [
                    'location' => $menu['location'],
                    'savedItems' => $menu['items'],
                    'draftChanges' => $menu['draftChanges'],
                ])
            @endforeach
        </div>
    </section>
</x-layouts::app>
