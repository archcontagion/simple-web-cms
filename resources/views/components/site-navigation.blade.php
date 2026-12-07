{{--
    Public header or footer menu, edited on the dashboard (App\Support\NavigationMenu).
    Links with visible subpages open a dropdown on hover and on keyboard focus; in the
    footer it opens upwards.
--}}
@props([
    'location',
])

@php
    use App\Enums\NavigationLocation;
    use App\Support\NavigationMenu;

    $navigationLinks = NavigationMenu::publicLinks($location);
    $opensUpwards = $location === NavigationLocation::Footer;
    $navigationLabel = $location === NavigationLocation::Footer ? __('Footer navigation') : __('Main navigation');
@endphp

@if ($navigationLinks !== [])
    <nav aria-label="{{ $navigationLabel }}" {{ $attributes }}>
        <ul class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
            @foreach ($navigationLinks as $navigationLink)
                <li @class(['relative', 'group' => $navigationLink->hasChildren()])>
                    <a
                        href="{{ $navigationLink->url }}"
                        @if ($navigationLink->opensInNewTab) target="_blank" rel="noopener" @endif
                        @if ($navigationLink->isCurrent) aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-1 underline-offset-4 hover:underline',
                            'font-semibold' => $navigationLink->containsCurrentPage(),
                        ])
                    >
                        {{ $navigationLink->label }}
                        @if ($navigationLink->hasChildren())
                            {{-- The arrow points the way the dropdown opens and flips while it is open. --}}
                            <flux:icon.chevron-down variant="micro" @class([
                                'transition-transform',
                                'group-hover:rotate-180 group-focus-within:rotate-180' => ! $opensUpwards,
                                'rotate-180 group-hover:rotate-0 group-focus-within:rotate-0' => $opensUpwards,
                            ]) />
                        @endif
                    </a>

                    @if ($navigationLink->hasChildren())
                        {{-- The padding bridges the gap to the link, so the dropdown stays open while the pointer moves onto it. --}}
                        <div @class([
                            'invisible absolute start-0 z-30 opacity-0 transition duration-150 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100',
                            'top-full pt-2' => ! $opensUpwards,
                            'bottom-full pb-2' => $opensUpwards,
                        ])>
                            <ul class="min-w-48 rounded-lg border border-zinc-200 bg-white py-1 shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                                @foreach ($navigationLink->children as $childLink)
                                    <li>
                                        <a
                                            href="{{ $childLink->url }}"
                                            @if ($childLink->isCurrent) aria-current="page" @endif
                                            @class([
                                                'block whitespace-nowrap px-4 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800',
                                                'font-semibold' => $childLink->isCurrent,
                                            ])
                                        >{{ $childLink->label }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
