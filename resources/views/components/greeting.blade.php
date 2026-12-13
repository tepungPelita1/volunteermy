{{-- "Good morning, Aizam" line above a page title. Time is Malaysia time (app timezone is UTC).
     Usage: <x-greeting /> --}}
@php
    $hour = now('Asia/Kuala_Lumpur')->hour;
    $part = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 18 => 'Good afternoon',
        default => 'Good evening',
    };
    // First word of the name only: "Volunteer Test" -> "Volunteer"
    $firstName = Str::before(auth()->user()->name, ' ');
@endphp

<p class="mb-1 text-[15px] font-semibold text-muted">{{ $part }}, {{ $firstName }} </p>
