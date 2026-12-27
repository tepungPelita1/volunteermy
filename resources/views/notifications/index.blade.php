{{-- Every notification of this user. Data from NotificationController@index --}}
<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Notifications</h1>
        <p class="text-muted">
            {{ auth()->user()->isOrganisation()
                ? 'We tell you here when an admin approves or rejects a listing.'
                : 'We remind you here one day before an activity in your calendar.' }}
        </p>
    </x-slot>

    @if ($notifications->isEmpty())
        <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
            <h2 class="text-lg font-bold tracking-tight">Nothing yet</h2>
            <p class="mt-2 text-[15px] text-muted">New notifications will show up here.</p>
        </div>
    @else
        <div class="max-w-3xl">
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}" class="mb-3 flex justify-end">
                    @csrf
                    @method('PATCH')
                    <button class="inline-flex h-11 items-center text-[15px] font-semibold underline">Mark all as read</button>
                </form>
            @endif
            <div class="divide-y divide-line overflow-hidden rounded-xl border border-line">
                @foreach ($notifications as $notification)
                    <x-notification-item :notification="$notification" />
                @endforeach
            </div>
            <div class="mt-5">{{ $notifications->links() }}</div>
        </div>
    @endif
</x-app-layout>
