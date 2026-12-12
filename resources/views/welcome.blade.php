{{-- Landing page. $opportunities, $states and $categories come from OpportunityController@index --}}
<x-public-layout title="Volunteering near you">
    {{-- Hero: headline + CTA on the left, colour mosaic with one sample card on the right --}}
    <section class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 md:px-11 lg:grid-cols-2 lg:py-24">
        <div>
            <h1 class="text-5xl font-bold leading-[1.02] tracking-tight md:text-[64px]">
                Volunteer where you live.
            </h1>
            <p class="mt-6 max-w-md text-lg text-muted">
                We collect volunteering listings from Malaysian sites, check them, and show you the ten that fit
                your area, your causes and your free days.
            </p>
            {{-- Buttons depend on who is looking: guest, volunteer or admin --}}
            <div class="mt-9 flex flex-wrap items-center gap-4">
                @guest
                    <a href="{{ route('register') }}"
                       class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        Find opportunities near me
                    </a>
                    <a href="{{ route('login') }}" class="text-[15px] font-semibold underline">I have an account</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            Review listings
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            See my top 10
                        </a>
                        <a href="{{ route('preferences.edit') }}" class="text-[15px] font-semibold underline">Edit preferences</a>
                    @endif
                @endguest
            </div>

            {{-- Live numbers from OpportunityController@index ($stats) --}}
            <dl class="mt-10 flex gap-10 border-t border-line pt-6">
                @foreach ([['listings', 'upcoming listings'], ['organisers', 'organisers'], ['causes', 'causes']] as [$key, $label])
                    <div>
                        <dt class="sr-only">{{ ucfirst($label) }}</dt>
                        <dd class="text-3xl font-bold tracking-tight">{{ $stats[$key] }}</dd>
                        <dd class="text-sm text-muted">{{ $label }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div aria-hidden="true" class="relative grid h-[420px] grid-cols-3 grid-rows-3 gap-2.5">
            <div class="rounded-2xl bg-cat-green"></div>
            <div class="col-span-2 rounded-2xl bg-cat-yellow"></div>
            <div class="row-span-2 rounded-2xl bg-cat-blue"></div>
            <div class="rounded-2xl bg-cat-pink"></div>
            <div class="rounded-2xl bg-cat-purple"></div>
            <div class="col-span-2 rounded-2xl bg-cat-orange"></div>

            {{-- Sample listing card (static example, not real data) --}}
            <div class="absolute left-1/2 top-1/2 w-72 -translate-x-1/2 -translate-y-1/2 overflow-hidden rounded-xl border border-line bg-white">
                <div class="flex h-16 items-start justify-between bg-cat-orange p-3">
                    <span class="rounded-md bg-white px-2 py-0.5 text-xs font-semibold">Food & Hunger</span>
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-ink text-xs font-bold text-white">1</span>
                </div>
                <div class="p-4">
                    <p class="font-bold tracking-tight">Soup Kitchen Server</p>
                    <p class="text-sm text-muted">Kechara Soup Kitchen</p>
                    <p class="mt-2 text-sm">Sat · <span class="font-semibold">4.2 km</span> · Chow Kit</p>
                    <div class="mt-3 h-1.5 rounded-full bg-line">
                        <div class="h-1.5 w-[88%] rounded-full bg-ink"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Every published listing with filters, open to everyone (from OpportunityController@index) --}}
    <section id="opportunities" class="mx-auto max-w-6xl scroll-mt-6 px-6 pb-16 md:px-11">
        <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Upcoming opportunities</h2>
        <p class="mt-2 text-muted">Anyone can browse. Log in to see distance and your personal match.</p>

        {{-- Filters: a plain GET form back to "/", so they end up in the URL --}}
        <form method="GET" action="{{ route('home') }}#opportunities" class="mb-8 mt-6 flex flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search title or organiser" aria-label="Search"
                   class="h-11 w-full rounded-md border-field bg-white px-4 text-[15px] focus:border-ink focus:ring-1 focus:ring-ink sm:w-64">

            <select name="category" aria-label="Cause"
                    class="h-11 rounded-md border-field bg-white pl-4 pr-10 text-[15px] focus:border-ink focus:ring-1 focus:ring-ink">
                <option value="">All causes</option>
                @foreach ($categories as $slug => $label)
                    <option value="{{ $slug }}" @selected(request('category') === $slug)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="state" aria-label="State"
                    class="h-11 rounded-md border-field bg-white pl-4 pr-10 text-[15px] focus:border-ink focus:ring-1 focus:ring-ink">
                <option value="">All states</option>
                @foreach ($states as $state)
                    <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                @endforeach
            </select>

            <select name="sort" aria-label="Sort by"
                    class="h-11 rounded-md border-field bg-white pl-4 pr-10 text-[15px] focus:border-ink focus:ring-1 focus:ring-ink">
                @foreach ($sorts as $key => [, , $label])
                    <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">
                Filter
            </button>
            @if (request()->hasAny(['q', 'category', 'state', 'sort']))
                <a href="{{ route('home') }}#opportunities" class="text-[15px] text-muted underline hover:text-ink">Clear</a>
            @endif
            <span class="ml-auto text-sm text-muted">{{ $opportunities->total() }} {{ Str::plural('listing', $opportunities->total()) }}</span>
        </form>

        @if ($opportunities->isEmpty())
            <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
                <h3 class="text-lg font-bold tracking-tight">Nothing here yet</h3>
                <p class="mx-auto mt-2 max-w-md text-[15px] text-muted">No upcoming listings match these filters. Try another keyword, cause or state.</p>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($opportunities as $opportunity)
                    <x-opportunity-card :opportunity="$opportunity" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $opportunities->links() }}
            </div>
        @endif
    </section>

    {{-- How it works: 3 columns split by thin rules --}}
    <section class="bg-subtle">
        <div class="mx-auto max-w-6xl px-6 py-16 md:px-11">
            <h2 class="text-3xl font-bold tracking-tight md:text-4xl">How it works</h2>
            <div class="mt-10 grid divide-y divide-line md:grid-cols-3 md:divide-x md:divide-y-0">
                @foreach ([
                    ['Tell us about you', 'Pick your town, how far you will travel, the causes you care about and the days you are free.'],
                    ['We do the searching', 'Listings from several sites are cleaned and checked by an admin, then filtered to your travel radius.'],
                    ['Sign up with the organiser', 'Open a listing and register on the organiser\'s own site. We just point you there.'],
                ] as $i => [$title, $text])
                    <div class="py-6 md:px-8 md:py-0 md:first:pl-0">
                        <p class="text-sm font-semibold text-muted">Step {{ $i + 1 }}</p>
                        <h3 class="mt-2 text-xl font-bold tracking-tight">{{ $title }}</h3>
                        <p class="mt-2 text-[15px] text-muted">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Causes: one colour tile per category (labels from config/categories.php) --}}
    <section class="mx-auto max-w-6xl px-6 py-16 md:px-11">
        <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Causes you can help</h2>
        <p class="mt-2 text-muted">Choose as many as you like in your preferences.</p>
        @php
            $tiles = ['bg-cat-green', 'bg-cat-blue', 'bg-cat-yellow', 'bg-cat-purple', 'bg-cat-orange',
                      'bg-cat-pink', 'bg-cat-orange', 'bg-cat-green', 'bg-cat-yellow', 'bg-cat-blue'];
        @endphp
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach (config('categories') as $slug => $label)
                <div class="{{ $tiles[$loop->index] }} flex h-28 items-end rounded-2xl p-4">
                    <span class="rounded-md bg-white px-2.5 py-1 text-[13px] font-semibold">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </section>
</x-public-layout>
