{{-- One opportunity card: category cover, rank badge, details, match bar.
     Distance and match only show when the dashboard computed them (guests browsing have neither). --}}
@props(['opportunity', 'rank' => null])

@php
    // Category -> colour block (design.md: colours only as covers, never as text)
    $covers = [
        'community' => 'bg-cat-green', 'environment' => 'bg-cat-green',
        'education' => 'bg-cat-blue', 'disability-inclusion' => 'bg-cat-blue',
        'children-youth' => 'bg-cat-yellow', 'animals' => 'bg-cat-yellow',
        'hunger' => 'bg-cat-orange', 'disaster' => 'bg-cat-orange',
        'health' => 'bg-cat-pink',
        'elderly' => 'bg-cat-purple',
    ];
    $cover = $covers[$opportunity->category] ?? 'bg-subtle';
    $label = config('categories')[$opportunity->category] ?? $opportunity->category;
@endphp

<article class="flex flex-col overflow-hidden rounded-xl border border-line bg-white transition-colors hover:border-ink">
    <div class="{{ $cover }} relative flex h-28 items-start justify-between p-4">
        <span class="rounded-md bg-white px-2.5 py-1 text-[13px] font-semibold">{{ $label }}</span>
        @if ($rank)
            <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-ink px-2 text-sm font-bold text-white"
                  aria-label="Rank {{ $rank }}">{{ $rank }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-lg font-bold leading-snug tracking-tight">{{ $opportunity->title }}</h3>
        <p class="mt-1 text-[15px] text-muted">{{ $opportunity->organiser }}</p>

        <p class="mb-5 mt-3 text-sm">
            {{ $opportunity->start_at->format('D, j M · g:i A') }}
            @isset($opportunity->distance_km)
                <span class="text-muted">·</span>
                <span class="font-semibold">{{ number_format($opportunity->distance_km, 1) }} km</span>
            @endisset
            <span class="text-muted">·</span>
            {{ $opportunity->location_text }}
        </p>

        {{-- Match bar = fuzzy suitability score (0-100) --}}
        @isset($opportunity->score)
        <div class="mb-5">
            <div class="mb-1.5 flex justify-between text-[13px]">
                <span class="text-muted">Match</span>
                <span class="font-semibold">{{ $opportunity->score }}%</span>
            </div>
            <div class="h-1.5 rounded-full bg-line" role="progressbar" aria-valuenow="{{ $opportunity->score }}" aria-valuemin="0" aria-valuemax="100" aria-label="Match score">
                <div class="h-1.5 rounded-full bg-ink" style="width: {{ $opportunity->score }}%"></div>
            </div>
        </div>
        @endisset

        <a href="{{ route('opportunities.show', $opportunity) }}"
           class="mt-auto inline-flex h-11 items-center justify-center rounded-md border border-field text-[15px] font-semibold hover:border-ink">
            View details
        </a>
    </div>
</article>
