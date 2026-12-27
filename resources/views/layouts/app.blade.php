<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Real-time bell (resources/js/bell.js). Left out when Reverb is not the broadcaster. --}}
        @if (config('broadcasting.default') === 'reverb' && ! Auth::user()->isAdmin())
            <meta name="bell" content="{{ json_encode([
                'key' => config('broadcasting.connections.reverb.key'),
                ...config('broadcasting.connections.reverb.browser'),
                'channel' => 'App.Models.User.'.Auth::id(),
                'listUrl' => route('notifications.latest', absolute: false),
            ]) }}">
        @endif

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
                <div class="flex items-start gap-5">
                    @isset($header)
                        <header class="mb-7 min-w-0 flex-1">
                            {{ $header }}
                        </header>
                    @endisset

                    {{-- Bell (desktop). Admins get no notifications yet. The mobile bell is in the top bar. --}}
                    @unless (Auth::user()->isAdmin())
                        <x-notification-bell class="ml-auto hidden md:block" />
                    @endunless
                </div>

                {{ $slot }}
            </main>
        </div>

        <x-flash />{{-- global "Saved" toast from session('status') --}}
        <x-bell-toast />{{-- new notification, over WebSocket --}}
    </body>
</html>
