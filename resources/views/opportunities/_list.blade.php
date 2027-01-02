{{-- Listing filters + card grid. Used by welcome.blade.php (guests) and opportunities/browse.blade.php (logged in).
     Needs: $opportunities, $categories, $states, $sorts, $sort, $formAction (from OpportunityController::listing) --}}
    {{-- Filters: a plain GET form back to the same page ($formAction), so they end up in the URL --}}
    <form method="GET" action="{{ $formAction }}" class="mb-8 mt-6 flex flex-wrap items-center gap-3">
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
            <a href="{{ $formAction }}" class="text-[15px] text-muted underline hover:text-ink">Clear</a>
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
