{{-- Landing page. $opportunities, $states and $categories come from OpportunityController@index --}}
<x-public-layout title="Volunteering near you">
    {{-- Hero: headline + CTA on the left (5/12), square-grid map of Malaysia on the right (7/12) --}}
    {{-- lg+: the hero fills exactly one screen under the 85px header (100svh - 85px) and centres its content,
         so at 100% zoom nothing is cut and the next section starts below the fold.
         More padding at the bottom than the top lifts the content a little above the exact centre.
         xl+: wider container (7xl) and bigger type, button, numbers, map and tag, so a 1440px screen is filled --}}
    <section class="mx-auto grid max-w-6xl xl:max-w-7xl items-center gap-12 px-6 py-16 md:px-11 lg:min-h-[calc(100svh-85px)] lg:grid-cols-[5fr_7fr] lg:content-center lg:pb-24 lg:pt-6">
        <div>
            <h1 class="text-5xl font-bold leading-[1.02] tracking-tight md:text-[64px] xl:text-[72px]">
                Volunteer where you live.
            </h1>
            <p class="mt-6 max-w-md text-lg text-muted xl:max-w-lg xl:text-xl xl:leading-relaxed">
                We collect volunteering listings from Malaysian sites, check them, and show you the ten that fit
                your area, your causes and your free days.
            </p>
            {{-- Buttons depend on who is looking: guest, volunteer or admin --}}
            <div class="mt-9 flex flex-wrap items-center gap-4 xl:mt-10">
                @guest
                    <a href="{{ route('register') }}"
                       class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base xl:h-14 xl:px-8 xl:text-lg font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                        Find opportunities near me
                    </a>
                    <a href="{{ route('login') }}" class="text-[15px] font-semibold underline xl:text-base">I have an account</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base xl:h-14 xl:px-8 xl:text-lg font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            Review listings
                        </a>
                    @elseif (auth()->user()->isOrganisation())
                        <a href="{{ route('org.dashboard') }}"
                           class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base xl:h-14 xl:px-8 xl:text-lg font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            My organisation
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex h-12 items-center rounded-md bg-ink px-6 text-base xl:h-14 xl:px-8 xl:text-lg font-semibold text-white hover:bg-black focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">
                            See my top 10
                        </a>
                        <a href="{{ route('preferences.edit') }}" class="text-[15px] font-semibold underline xl:text-base">Edit preferences</a>
                    @endif
                @endguest
            </div>

            {{-- Live numbers from OpportunityController@index ($stats) --}}
            <dl class="mt-10 flex gap-10 border-t border-line pt-6 xl:mt-12 xl:gap-14 xl:pt-8">
                @foreach ([['listings', 'upcoming listings'], ['organisers', 'organisers'], ['causes', 'causes']] as [$key, $label])
                    <div>
                        <dt class="sr-only">{{ ucfirst($label) }}</dt>
                        <dd class="text-3xl font-bold tracking-tight xl:text-4xl">{{ $stats[$key] }}</dd>
                        <dd class="text-sm text-muted xl:text-base">{{ $label }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Map: public/images/malaysia-map.svg, one square per cell, coloured by state; Kuala Lumpur is the black square.
             No panel behind it: the squares are the shape. The map takes 7/12 of the hero and bleeds a little past
             the right edge on wide screens (lg: 32px; xl: up to 96px, less when the screen is only just wider than the
             7xl container, so there is never a sideways scroll) so the squares are big enough to read
             (about 5px each at xl instead of 3px in a half column). width/height are set so the page does not jump.
             The tag is pinned next to KL with % positions (KL right edge = 84/604 of the width,
             centre = 140/219 of the height). Static example, not real data. --}}
        <figure class="lg:-mr-8 xl:mr-[calc(-1*min(6rem,(100vw_-_80rem)/2_+_2.25rem))]">
            {{-- relative wrapper = exactly the map image, so the % positions below match the SVG --}}
            <div class="relative">
            <img src="{{ asset('images/malaysia-map.svg') }}" alt="Map of Malaysia drawn as coloured squares, one colour per state"
                 class="w-full" width="604" height="219">

            {{-- Tag: sharp black-and-white rectangles so it reads on any state colour (ink on white, about 18:1).
                 32px tall (6 map squares at xl), 13px text that never wraps --}}
            <div class="absolute left-[14.6%] top-[63.9%] flex h-8 -translate-y-1/2 items-stretch border border-ink xl:h-9">
                <span class="flex w-8 items-center justify-center bg-ink xl:w-9" aria-hidden="true">
                    <span class="h-2 w-2 rounded-full bg-white"></span>
                </span>
                <span class="flex items-center gap-1.5 whitespace-nowrap bg-white px-3 text-[13px] font-semibold text-ink xl:px-4 xl:text-sm">
                    Soup Kitchen Server
                    <span class="font-normal text-muted">· 4.2 km</span>
                </span>
            </div>

            {{-- Region labels: decoration in the empty sea, placed with % of the map like the tag --}}
            <div aria-hidden="true" class="text-[11px] font-semibold uppercase tracking-[0.2em] text-muted xl:text-xs">
                <span class="absolute left-[24%] top-[86%] bg-white/90 px-1.5">Peninsular</span>
                <span class="absolute left-[50%] top-[52%] bg-white/90 px-1.5">Sarawak</span>
                <span class="absolute left-[86%] top-[56%] bg-white/90 px-1.5">Sabah</span>
            </div>
            </div>

            {{-- Legend under the map (outside the wrapper so it does not change the % positions) --}}
            <figcaption class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-2 text-[13px] text-muted xl:text-sm">
                <span class="flex items-center gap-2"><i class="h-2.5 w-2.5 bg-ink"></i>You are here · Kuala Lumpur</span>
                <span class="flex items-center gap-2">
                    <span class="flex gap-0.5" aria-hidden="true">
                        <i class="h-2.5 w-2.5 bg-cat-green"></i><i class="h-2.5 w-2.5 bg-cat-yellow"></i><i class="h-2.5 w-2.5 bg-cat-pink"></i><i class="h-2.5 w-2.5 bg-cat-blue"></i>
                    </span>
                    One colour per state
                </span>
            </figcaption>
        </figure>
    </section>

    {{-- Every published listing with filters, open to everyone (from OpportunityController@index) --}}
    <section id="opportunities" class="mx-auto max-w-6xl xl:max-w-7xl scroll-mt-6 px-6 pb-16 md:px-11">
        <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Upcoming opportunities</h2>
        <p class="mt-2 text-muted">Anyone can browse. Log in to see distance and your personal match.</p>

        @include('opportunities._list')
    </section>

    {{-- How it works: 3 columns split by thin rules --}}
    <section class="bg-subtle">
        <div class="mx-auto max-w-6xl xl:max-w-7xl px-6 py-16 md:px-11">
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

    {{-- Causes: one photo tile per category. Photo = public/images/categories/{slug}.jpg,
         band colour = Opportunity::CATEGORY_COLOURS, count = $causeCounts from the controller.
         Each tile filters the list above with ?category=slug --}}
    <section class="mx-auto max-w-6xl xl:max-w-7xl px-6 py-16 md:px-11">
        <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Causes you can help</h2>
        <p class="mt-2 text-muted">Pick one to see its listings. Choose as many as you like in your preferences.</p>
        <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @foreach (config('categories') as $slug => $label)
                @php
                    $count = $causeCounts[$slug] ?? 0;
                    $colour = \App\Models\Opportunity::CATEGORY_COLOURS[$slug] ?? 'bg-ink';
                    // Yellow and orange bands are light, so they need dark text for contrast
                    $text = in_array($colour, ['bg-cat-yellow', 'bg-cat-orange']) ? 'text-ink' : 'text-white';
                @endphp
                <a href="{{ route('home', ['category' => $slug]) }}#opportunities"
                   @class(['group block overflow-hidden rounded-2xl focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2', 'opacity-60' => $count === 0])>
                    <div class="h-40 overflow-hidden bg-subtle">
                        <img src="{{ asset("images/categories/{$slug}.jpg") }}" alt="" loading="lazy"
                             class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                    </div>
                    <div class="{{ $colour }} {{ $text }} flex items-center justify-between gap-2 px-4 py-3">
                        <div>
                            <p class="text-[15px] font-bold leading-tight">{{ $label }}</p>
                            <p class="text-[13px] opacity-80">{{ $count ? $count.' '.Str::plural('listing', $count) : 'None yet' }}</p>
                        </div>
                        <span class="text-xl transition group-hover:translate-x-1" aria-hidden="true">&rarr;</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
</x-public-layout>
