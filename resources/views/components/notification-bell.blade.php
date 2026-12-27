{{-- Bell with the unread count. Desktop: opens a small list. Mobile (:dropdown="false"): goes to the full page. --}}
@props(['dropdown' => true])

@php
    $unread = auth()->user()->unreadNotifications()->count();
    $label = $unread ? "Notifications, {$unread} new" : 'Notifications';
    $button = 'relative flex h-11 w-11 items-center justify-center rounded-md border border-field hover:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-ink';
@endphp

@if ($dropdown)
    <div {{ $attributes->class('relative') }} x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
        <button type="button" class="{{ $button }}" @click="open = ! open" :aria-expanded="open" aria-label="{{ $label }}">
            @include('notifications._icon')
        </button>

        <div x-show="open" x-cloak class="absolute right-0 z-20 mt-2 w-96 overflow-hidden rounded-xl border border-line bg-white shadow-lg">
            <div class="border-b border-line px-4 py-3 font-semibold">Notifications</div>
            <div class="max-h-96 divide-y divide-line overflow-y-auto">
                @forelse (auth()->user()->notifications()->limit(5)->get() as $notification)
                    <x-notification-item :notification="$notification" />
                @empty
                    <p class="px-4 py-8 text-center text-sm text-muted">Nothing yet.</p>
                @endforelse
            </div>
            <a href="{{ route('notifications.index') }}" class="block border-t border-line px-4 py-3 text-center text-sm font-semibold hover:bg-hover">View all</a>
        </div>
    </div>
@else
    <a href="{{ route('notifications.index') }}" aria-label="{{ $label }}" {{ $attributes->class($button) }}>
        @include('notifications._icon')
    </a>
@endif
