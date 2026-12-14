<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

{{-- Only with a session: public pages for ordinary visitors have none (no cookies). --}}
@if (request()->hasSession())
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endif

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

@if ($followsAppearanceSetting ?? false)
    {{-- Public site: light / dark / system as chosen with the appearance switch. --}}
    @fluxAppearance
@else
    {{--
        Admin and auth pages always stay dark (class="dark" on <html>), but they hold the
        appearance switch for the public site. Flux calls window.Flux.applyAppearance whenever
        the choice changes; this version only stores it (as @fluxAppearance would) and leaves
        the page's own theme alone. Without it Flux would forget the choice.
    --}}
    <style>
        :root.dark {
            color-scheme: dark;
        }
    </style>
    <script>
        window.Flux = {
            applyAppearance(appearance) {
                // Browsers can deny access to localStorage, so storing the choice is best-effort.
                try {
                    if (appearance === 'light' || appearance === 'dark') {
                        window.localStorage.setItem('flux.appearance', appearance);
                    } else {
                        window.localStorage.removeItem('flux.appearance');
                    }
                } catch {}
            },
        };
    </script>
@endif
