{{-- Layout for guests: top nav + footer, no sidebar. Used by the landing page and public listing pages. --}}
@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'VolunteerMY') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-white font-sans text-ink antialiased">
        <header class="border-b border-line">
            <div class="mx-auto flex max-w-6xl xl:max-w-7xl items-center justify-between gap-4 px-6 py-5 md:px-11">
                <a href="/" class="flex items-center gap-2.5 text-lg font-bold tracking-tight">
                    <x-application-logo />
                    VolunteerMY
                </a>
                <nav class="flex items-center gap-3 text-[15px]">
                    @auth
                        <a href="{{ route(auth()->user()->homeRoute()) }}"
                           class="inline-flex h-11 items-center rounded-md bg-ink px-5 font-semibold text-white hover:bg-black">
                            Go to dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 font-semibold hover:underline">Log in</a>
                        <a href="{{ route('register') }}"
                           class="inline-flex h-11 items-center rounded-md bg-ink px-5 font-semibold text-white hover:bg-black">
                            Sign up
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            {{-- Same "header" slot as the app layout, so one view can use either layout --}}
            @isset($header)
                <div class="mx-auto max-w-6xl xl:max-w-7xl px-6 pt-10 md:px-11">
                    <header class="mb-7">{{ $header }}</header>
                </div>
                <div class="mx-auto max-w-6xl xl:max-w-7xl px-6 pb-16 md:px-11">
                    {{ $slot }}
                </div>
            @else
                {{ $slot }}
            @endisset
        </main>

        <footer class="border-t border-line">
            <div class="mx-auto flex max-w-6xl xl:max-w-7xl flex-wrap items-center justify-between gap-3 px-6 py-8 text-sm text-muted md:px-11">
                <span class="flex items-center gap-2.5 font-bold text-ink">
                    <x-application-logo />
                    VolunteerMY
                </span>
                @guest
                    <a href="{{ route('register.organisation') }}" class="font-semibold text-ink underline">Register your organisation</a>
                @endguest
                <span>ITT626 Back-End Technology.</span>
            </div>
        </footer>

        <x-flash />{{-- global "Saved" toast from session('status') --}}
    </body>
</html>
