{{-- One opportunity card: category cover, rank badge, details, match bar.
     Distance and match only show when the dashboard computed them (guests browsing have neither). --}}
@props(['opportunity', 'rank' => null])

@php
    // Category -> colour block (design.md: colours only as covers, never as text)
    $cover = \App\Models\Opportunity::CATEGORY_COLOURS[$opportunity->category] ?? 'bg-subtle';
    $label = config('categories')[$opportunity->category] ?? $opportunity->category;
@endphp

<article class="flex flex-col overflow-hidden rounded-xl border border-line bg-white transition-colors hover:border-ink">
    {{-- Cover: photo (listing's own, else the cause photo) on top of the category colour.
         object-cover fills the fixed-height box and crops the extra, so any image size fits without stretching.
         If the listing photo fails, onerror swaps to the cause photo; if that fails too, the img is removed and the colour shows. --}}
    <div class="{{ $cover }} relative flex h-40 items-start justify-between p-4">
        <img src="{{ $opportunity->cover_image }}" alt="" loading="lazy"
             data-fallback="{{ $opportunity->category_image }}"
             onerror="if (this.dataset.fallback && this.src !== this.dataset.fallback) { this.src = this.dataset.fallback } else { this.remove() }"
             class="absolute inset-0 h-full w-full object-cover object-center">
        <span class="relative rounded-md bg-white px-2.5 py-1 text-[13px] font-semibold">{{ $label }}</span>
        @if ($rank)
            <span class="relative inline-flex h-8 min-w-8 items-center justify-center rounded-full bg-ink px-2 text-sm font-bold text-white"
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

        {{-- Relative time: "Starts in 3 days" / "Added 2 days ago" (Carbon diffForHumans) --}}
        <p class="-mt-3 mb-5 text-[13px] text-muted">
            Starts in {{ $opportunity->start_at->diffForHumans(null, true) }}
            @if ($opportunity->created_at)
                · Added {{ $opportunity->created_at->diffForHumans() }}
            @endif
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
            {{-- Why this match: the fuzzy sets that drove the score, in plain words --}}
            @if (! empty($opportunity->why))
                <ul class="mt-2.5 flex flex-wrap gap-1.5 text-[13px]" aria-label="Why this match">
                    @foreach ($opportunity->why as $reason)
                        <li class="rounded-md bg-subtle px-2 py-0.5">{{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        @endisset

        <div class="mt-auto flex items-center gap-2">
            <a href="{{ route('opportunities.show', $opportunity) }}"
               class="inline-flex h-11 flex-1 items-center justify-center rounded-md border border-field text-[15px] font-semibold hover:border-ink">
                View details
            </a>
            <x-save-button :opportunity="$opportunity" />
        </div>
    </div>
</article>
