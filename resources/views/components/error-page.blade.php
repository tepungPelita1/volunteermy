{{-- Shared look for error pages (resources/views/errors/*.blade.php). Laravel picks errors/404 etc. automatically.
     Message only, no buttons: the top nav already links home / to the dashboard. --}}
@props(['code', 'title', 'message'])

<x-public-layout :title="$title">
    <section class="mx-auto flex max-w-xl flex-col items-center px-6 py-24 text-center">
        <p class="text-sm font-semibold text-muted">Error {{ $code }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight md:text-5xl">{{ $title }}</h1>
        <p class="mt-4 text-lg text-muted">{{ $message }}</p>
    </section>
</x-public-layout>
