{{--
    Public header or footer menu, edited on the dashboard (App\Support\NavigationMenu).

    variant "bar" (default): links in a row; links with visible subpages open a dropdown on
    hover and on keyboard focus (in the footer it opens upwards).
    variant "stacked": one link per line for the mobile menu; subpages fold out with a
    separate button, so the parent link itself still opens its page.
--}}
@props([
    'location',
    'variant' => 'bar',
])

@php
    use App\Enums\NavigationLocation;
    use App\Support\NavigationMenu;

    $navigationLinks = NavigationMenu::publicLinks($location);
    $opensUpwards = $location === NavigationLocation::Footer;
    $navigationLabel = $location === NavigationLocation::Footer ? __('Footer navigation') : __('Main navigation');
@endphp

@if ($navigationLinks !== [] && $variant === 'stacked')
    <nav aria-label="{{ $navigationLabel }}" {{ $attributes }}>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($navigationLinks as $navigationLink)
                @php
                    $submenuId = 'mobile-submenu-'.$loop->index;
                @endphp
                {{-- The group with the current page starts unfolded. --}}
                <li x-data="{ isExpanded: @js($navigationLink->containsCurrentPage()) }">
                    <div class="flex items-center justify-between gap-2">
                        <a
                            href="{{ $navigationLink->url }}"
                            @if ($navigationLink->opensInNewTab) target="_blank" rel="noopener" @endif
                            @if ($navigationLink->isCurrent) aria-current="page" @endif
                            @class([
                                'block flex-1 py-3 underline-offset-4 hover:underline',
                                'font-semibold' => $navigationLink->containsCurrentPage(),
                            ])
                        >{{ $navigationLink->label }}</a>

                        @if ($navigationLink->hasChildren())
                            <button
                                type="button"
                                class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-md hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                aria-controls="{{ $submenuId }}"
                                x-bind:aria-expanded="isExpanded.toString()"
                                aria-expanded="{{ $navigationLink->containsCurrentPage() ? 'true' : 'false' }}"
                                aria-label="{{ __('Subpages of :page', ['page' => $navigationLink->label]) }}"
                                x-on:click="isExpanded = ! isExpanded"
                            >
                                <flux:icon.chevron-down variant="mini" class="transition-transform" x-bind:class="isExpanded && 'rotate-180'" />
                            </button>
                        @endif
                    </div>

                    @if ($navigationLink->hasChildren())
                        <ul
                            id="{{ $submenuId }}"
                            x-show="isExpanded"
                            @unless ($navigationLink->containsCurrentPage()) x-cloak @endunless
                            class="mb-3 space-y-1 border-s border-zinc-200 ps-4 dark:border-zinc-700"
                        >
                            @foreach ($navigationLink->children as $childLink)
                                <li>
                                    <a
                                        href="{{ $childLink->url }}"
                                        @if ($childLink->isCurrent) aria-current="page" @endif
                                        @class([
                                            'block py-2 underline-offset-4 hover:underline',
                                            'font-semibold' => $childLink->isCurrent,
                                        ])
                                    >{{ $childLink->label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@elseif ($navigationLinks !== [])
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
