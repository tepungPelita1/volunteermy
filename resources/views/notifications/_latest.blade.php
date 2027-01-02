{{-- Newest 5, inside the bell's dropdown. Also returned alone by notifications.latest for the real-time bell. --}}
@forelse (auth()->user()->notifications()->limit(5)->get() as $notification)
    <x-notification-item :notification="$notification" />
@empty
    <p class="px-4 py-8 text-center text-sm text-muted">Nothing yet.</p>
@endforelse
