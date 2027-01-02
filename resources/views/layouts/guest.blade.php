<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink bg-white antialiased">
        <div class="min-h-screen flex">
            <!-- Left: colour-block mosaic (hidden on small screens) -->
            <div aria-hidden="true" class="hidden lg:flex flex-1 p-6">
                <div class="relative flex-1 grid grid-cols-3 grid-rows-4 gap-2.5 rounded-3xl bg-subtle p-7">
                    <div class="relative overflow-hidden rounded-2xl bg-cat-pink">
                        <div class="absolute inset-x-5 bottom-0 h-1/2 rounded-t-[80px] bg-[#F7A1BC]"></div>
                    </div>
                    <div class="relative col-span-2 overflow-hidden rounded-2xl bg-cat-green">
                        <div class="absolute -right-8 -top-16 h-40 w-40 rounded-full bg-[#1E8E6E]"></div>
                    </div>
                    <div class="relative col-span-2 row-span-2 overflow-hidden rounded-2xl bg-cat-blue">
                        <div class="absolute left-1/2 top-1/2 h-56 w-56 -translate-x-1/2 -translate-y-1/2 rounded-full border-[28px] border-[#8FC0FA]"></div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl bg-cat-yellow">
                        <div class="absolute left-0 top-0 h-20 w-20 rounded-br-[80px] bg-cat-orange"></div>
                    </div>
                    <div class="rounded-2xl bg-cat-purple"></div>
                    <div class="relative col-span-3 overflow-hidden rounded-2xl bg-cat-orange">
                        <div class="absolute -inset-x-10 -bottom-16 h-32 rounded-full bg-cat-yellow"></div>
                    </div>
                    <div class="absolute left-[52px] top-[52px] rounded-full bg-white px-6 py-3.5 text-[22px] font-bold tracking-tight">
                        Volunteering is awesome!
                    </div>
                </div>
            </div>

            <!-- Right: logo, top link and the page's form -->
            <div class="flex flex-1 flex-col px-6 py-10 sm:px-16">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="/" class="flex items-center gap-2.5 text-lg font-bold tracking-tight">
                        <x-application-logo />
                        VolunteerMY
                    </a>
                    @isset($topLink)
                        <p class="text-[15px] text-muted">{{ $topLink }}</p>
                    @endisset
                </div>

                <div class="my-auto w-full max-w-[440px] pt-12">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
