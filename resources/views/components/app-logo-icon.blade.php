{{--
    Site logo (Tabler "circle-square" icon). Drawn with the current text colour, so it is
    dark on light backgrounds and white where a usage sets text-white. Size comes from the
    usage's classes (e.g. size-6); width/height 48 is only the fallback without a class.
--}}
<svg
    xmlns="http://www.w3.org/2000/svg"
    width="48"
    height="48"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    {{ $attributes->class('tabler-icon tabler-icon-circle-square') }}
>
    <path d="M3 9.5a6.5 6.5 0 1 0 13 0a6.5 6.5 0 1 0 -13 0" />
    <path d="M10 12a2 2 0 0 1 2 -2h7a2 2 0 0 1 2 2v7a2 2 0 0 1 -2 2h-7a2 2 0 0 1 -2 -2l0 -7" />
</svg>
