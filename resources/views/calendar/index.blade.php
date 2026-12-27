{{-- Volunteer calendar. Data comes from CalendarController@index --}}
<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Calendar</h1>
        <p class="text-[15px] text-muted">Activities you added. Days with more than one are marked as a clash.</p>
    </x-slot>

    @php $navButton = 'inline-flex h-11 items-center justify-center rounded-md border border-field text-[15px] font-semibold hover:border-ink'; @endphp

    <div class="max-w-5xl">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold tracking-tight">{{ $month->format('F Y') }}</h2>
            <nav class="flex gap-2" aria-label="Change month">
                <a href="{{ route('calendar.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="{{ $navButton }} w-11" aria-label="Previous month">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
                </a>
                <a href="{{ route('calendar.index') }}" class="{{ $navButton }} px-4">Today</a>
                <a href="{{ route('calendar.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="{{ $navButton }} w-11" aria-label="Next month">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                </a>
            </nav>
        </div>

        {{-- gap-px over a grey background draws the grid lines --}}
        <div class="grid grid-cols-7 gap-px overflow-hidden rounded-xl border border-line bg-line">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)
                <div @class([
                    'px-1 py-2 text-center text-[13px] font-semibold',
                    'bg-cat-green text-ink' => in_array(strtolower($name), $freeDays),
                    'bg-subtle text-muted' => ! in_array(strtolower($name), $freeDays),
                ])>{{ $name }}</div>
            @endforeach

            @foreach ($days as $day)
                @php
                    $date = $day->toDateString();
                    $items = $byDate->get($date, collect());
                    $clash = $items->count() > 1;
                    $inMonth = $day->month === $month->month;
                    $free = $inMonth && in_array(strtolower($day->format('D')), $freeDays);
                @endphp
                {{-- White wrapper keeps the light tints clean over the grey grid lines --}}
                <div class="min-w-0 bg-white">
                <div @class([
                    'h-full min-h-16 p-1 md:min-h-28 md:p-2',
                    'bg-subtle' => ! $inMonth && ! $clash,
                    'bg-cat-green/10' => $free && ! $clash,
                    'bg-danger/10 ring-2 ring-inset ring-danger' => $clash,
                ])>
                    <div class="mb-1 flex items-center justify-between gap-1 text-[13px]">
                        <time datetime="{{ $date }}" @class([
                            'flex h-6 min-w-6 items-center justify-center whitespace-nowrap rounded-full',
                            'bg-cat-yellow font-bold text-ink' => $date === $today,
                            'text-muted' => $date !== $today && ! $inMonth,
                        ]) @if ($date === $today) aria-current="date" @endif>{{ $inMonth ? $day->day : $day->format('j M') }}</time>
                        @if ($clash)
                            <span class="sr-only font-semibold text-danger md:not-sr-only">Clash</span>
                        @endif
                    </div>
                    @foreach ($items as $item)
                        {{-- Phones: colour bar only (titles are in the list below) --}}
                        <a href="{{ route('opportunities.show', $item) }}" title="{{ $item->title }}"
                           class="{{ \App\Models\Opportunity::CATEGORY_COLOURS[$item->category] ?? 'bg-field' }} mb-1 block h-3 rounded text-xs font-semibold text-ink hover:underline md:h-auto md:px-1.5 md:py-1">
                            <span class="sr-only md:not-sr-only md:block md:truncate">{{ $item->title }}</span>
                        </a>
                    @endforeach
                </div>
                </div>
            @endforeach
        </div>

        {{-- What the colours mean --}}
        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-[13px] text-muted">
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-cat-yellow" aria-hidden="true"></span>Today</li>
            @if ($freeDays)
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-cat-green" aria-hidden="true"></span><a href="{{ route('preferences.edit') }}" class="underline hover:text-ink">Your free days</a></li>
            @endif
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border-2 border-danger bg-danger/10" aria-hidden="true"></span>Clash</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-field bg-subtle" aria-hidden="true"></span>Another month</li>
        </ul>

        <h2 class="mb-3 mt-10 text-xl font-bold tracking-tight">Upcoming</h2>
        @if ($upcoming->isEmpty())
            <div class="rounded-xl border border-dashed border-field px-6 py-12 text-center">
                <p class="text-[15px] text-muted">Nothing planned yet. Open a listing and press "Add to calendar".</p>
                <a href="{{ route('browse') }}" class="mt-5 inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">Browse listings</a>
            </div>
        @else
            <ul class="divide-y divide-divider border-y border-divider">
                @foreach ($upcoming as $item)
                    <li class="flex items-center gap-4 py-4">
                        {{-- Date block in the cause colour, same colour as in the grid --}}
                        <div class="{{ \App\Models\Opportunity::CATEGORY_COLOURS[$item->category] ?? 'bg-field' }} flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-md leading-tight text-ink" aria-hidden="true">
                            <span class="text-xl font-bold">{{ $item->start_at->day }}</span>
                            <span class="text-xs font-semibold">{{ $item->start_at->format('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('opportunities.show', $item) }}" class="font-semibold hover:underline">{{ $item->title }}</a>
                            <p class="text-sm text-muted">{{ $item->start_at->format('D, j M Y · g:i A') }} · {{ $item->location_text }}</p>
                            @if ($byDate[$item->start_at->toDateString()]->count() > 1)
                                <p class="text-sm font-semibold text-danger">Clashes with another activity that day</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('calendar.destroy', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="{{ $navButton }} px-4" aria-label="Remove {{ $item->title }} from calendar">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-app-layout>
