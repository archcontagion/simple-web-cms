<x-layouts::app :title="__('Add :item', ['item' => $singularHeading])">
    <section class="w-full max-w-3xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <flux:heading size="xl">{{ __('Add :item', ['item' => $singularHeading]) }}</flux:heading>
            <x-form-actions form="filter-option-form" :submit-label="__('Create')" :cancel-url="route($routeNamePrefix.'.index')" />
        </div>

        <form id="filter-option-form" method="POST" data-unsaved-changes-guard action="{{ route($routeNamePrefix.'.store') }}" class="space-y-6">
            @csrf

            @include('pages.filter-options._form')

            <x-form-actions form="filter-option-form" :submit-label="__('Create')" :cancel-url="route($routeNamePrefix.'.index')" />
        </form>
    </section>
</x-layouts::app>
