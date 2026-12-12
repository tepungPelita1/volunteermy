{{-- Public page: guests get the top-nav layout, logged-in users their sidebar --}}
<x-dynamic-component :component="auth()->check() ? 'app-layout' : 'public-layout'" :title="$opportunity->title">
    <x-slot name="header">
        <a href="{{ url()->previous() === url()->current() ? (auth()->check() ? route('dashboard') : route('home')) : url()->previous() }}"
           class="mb-5 inline-flex h-10 w-10 items-center justify-center rounded-full border border-field hover:border-ink"
           aria-label="Back">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
        </a>
        <p class="mb-2 text-sm font-semibold text-muted">{{ $categories[$opportunity->category] ?? $opportunity->category }}</p>
        <h1 class="mb-2.5 text-[34px] font-bold leading-tight tracking-tight">{{ $opportunity->title }}</h1>
        <p class="text-[15px] text-muted">by {{ $opportunity->organiser }}</p>
    </x-slot>

    <div class="grid max-w-5xl gap-10 lg:grid-cols-[1fr_320px]">
        <div>
            <h2 class="mb-3 text-lg font-bold tracking-tight">About this opportunity</h2>
            <p class="text-[15px] leading-relaxed">{{ $opportunity->description ?: 'No description provided by the organiser.' }}</p>
        </div>

        {{-- Facts + register button --}}
        <aside class="h-fit rounded-xl border border-line p-6">
            <dl class="space-y-4 text-[15px]">
                <div>
                    <dt class="text-[13px] text-muted">Date</dt>
                    <dd class="font-semibold">{{ $opportunity->start_at->format('l, j F Y · g:i A') }}</dd>
                </div>
                <div>
                    <dt class="text-[13px] text-muted">Location</dt>
                    <dd class="font-semibold">{{ $opportunity->location_text }}</dd>
                </div>
                @if (! is_null($distanceKm))
                    <div>
                        <dt class="text-[13px] text-muted">Distance from you</dt>
                        <dd class="font-semibold">{{ number_format($distanceKm, 1) }} km</dd>
                    </div>
                @endif
                @if ($opportunity->min_age)
                    <div>
                        <dt class="text-[13px] text-muted">Minimum age</dt>
                        <dd class="font-semibold">{{ $opportunity->min_age }}</dd>
                    </div>
                @endif
            </dl>

            {{-- Registration happens on the organiser's site (out of scope to register here) --}}
            <a href="{{ $opportunity->registration_url }}" target="_blank" rel="noopener noreferrer"
               class="mt-6 inline-flex h-11 w-full items-center justify-center gap-2 rounded-md bg-ink text-[15px] font-semibold text-white hover:bg-black">
                Register on organiser's site
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
            </a>
            <p class="mt-3 text-center text-[13px] text-muted">Opens in a new tab</p>

            @guest
                <p class="mt-5 border-t border-line pt-4 text-[13px] text-muted">
                    <a href="{{ route('login') }}" class="font-semibold text-ink underline">Log in</a> to see how far this is from you.
                </p>
            @endguest
        </aside>
    </div>
</x-dynamic-component>
