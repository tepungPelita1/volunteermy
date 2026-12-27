{{-- "Add to calendar" on the details page (pivot table calendar_entries), with a same-day clash warning.
     Guests get a link to log in; admins and organisations see nothing. Uses `registered` from the parent x-data. --}}
@props(['opportunity'])

@php
    $user = auth()->user();
    $added = $user && $user->inCalendar($opportunity);
    $clashes = $user ? $user->clashesWith($opportunity) : collect();
    $button = 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-md border text-[15px] font-semibold hover:border-ink';
@endphp

@if ($opportunity->start_at->isFuture() || $added)
    @if (! $user)
        <a href="{{ route('login') }}" class="{{ $button }} mt-4 border-field">Log in to add to calendar</a>
    @elseif ($user->isVolunteer())
        <div class="mt-4">
            @if (! $added)
                <p x-show="registered" x-cloak class="mb-2 text-sm font-semibold">Registered? Save the date in your calendar.</p>
            @endif

            @if ($clashes->isNotEmpty())
                <div class="mb-3 rounded-md border border-danger p-3 text-sm">
                    <p class="font-semibold text-danger">Same day in your calendar</p>
                    <ul class="mt-1 space-y-1">
                        @foreach ($clashes as $clash)
                            <li><a href="{{ route('opportunities.show', $clash) }}" class="underline">{{ $clash->title }}</a>, {{ $clash->start_at->format('g:i A') }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Added: DELETE removes the pivot row. Not added: POST adds it (confirm=1 accepts the clash). --}}
            <form method="POST" action="{{ $added ? route('calendar.destroy', $opportunity) : route('calendar.store', $opportunity) }}">
                @csrf
                @if ($added)
                    @method('DELETE')
                @elseif ($clashes->isNotEmpty())
                    <input type="hidden" name="confirm" value="1">
                @endif
                <button type="submit" class="{{ $button }} border-field"
                        @unless ($added) :class="registered && 'ring-2 ring-ink'" @endunless>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                    {{ $added ? 'Remove from calendar' : ($clashes->isNotEmpty() ? 'Add anyway' : 'Add to calendar') }}
                </button>
            </form>

            @if ($added)
                <p class="mt-2 text-center text-[13px] text-muted">
                    In your calendar. <a href="{{ route('calendar.index', ['month' => $opportunity->start_at->format('Y-m')]) }}" class="font-semibold text-ink underline">View calendar</a>
                </p>
            @endif
        </div>
    @endif
@endif
