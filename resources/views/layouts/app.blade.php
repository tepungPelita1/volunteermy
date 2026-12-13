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
        <div class="min-h-screen md:flex">
            <!-- Sidebar (admin or volunteer menu) -->
            @include('layouts.navigation')

            <!-- Page Content -->
            <main class="min-w-0 flex-1 px-6 pb-14 pt-8 md:px-11">
                @isset($header)
                    <header class="mb-7">
                        {{ $header }}
                    </header>
                @endisset

                {{ $slot }}
            </main>
        </div>

        <x-flash />{{-- global "Saved" toast from session('status') --}}
    </body>
</html>
