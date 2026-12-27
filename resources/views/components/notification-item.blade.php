{{-- One notification as a button: marks it as read and opens its page --}}
@props(['notification'])

<form method="POST" action="{{ route('notifications.read', $notification->id) }}">
    @csrf
    @method('PATCH')
    <button {{ $attributes->class('flex w-full items-start gap-3 px-4 py-3.5 text-left hover:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ink') }}>
        <span @class(['mt-2 h-2 w-2 shrink-0 rounded-full', 'bg-danger' => ! $notification->read_at]) aria-hidden="true"></span>
        <span class="min-w-0 flex-1">
            <span @class(['block text-[15px]', 'font-semibold' => ! $notification->read_at])>
                {{ $notification->data['title'] }}
                @unless ($notification->read_at)
                    <span class="sr-only">(new)</span>
                @endunless
            </span>
            <span class="mt-0.5 block text-sm text-muted">{{ $notification->data['body'] }}</span>
            <span class="mt-0.5 block text-[13px] text-muted">{{ $notification->created_at->diffForHumans() }}</span>
        </span>
    </button>
</form>
