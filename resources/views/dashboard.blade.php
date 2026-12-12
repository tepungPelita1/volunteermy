<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Top 10 near you</h1>
        <p class="text-[15px] text-muted">Set your location, radius, causes and free days to get matched.</p>
    </x-slot>

    <!-- Tabs (static for now; real counts come in Phase 5) -->
    <div class="mb-7 flex gap-8 border-b border-divider text-[15px]">
        <span class="-mb-px flex items-center gap-2 border-b-2 border-ink pb-3 font-semibold">
            Top 10 <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-ink px-1.5 text-xs text-white">0</span>
        </span>
        <span class="pb-3 text-muted">All nearby</span>
        <span class="pb-3 text-muted">Past</span>
    </div>

    <!-- Empty state -->
    <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
        <h2 class="text-lg font-bold tracking-tight">No matches yet</h2>
        <p class="mx-auto mt-2 max-w-md text-[15px] text-muted">
            Once listings are approved and your preferences are set, your top 10 opportunities show up here as cards.
        </p>
    </div>
</x-app-layout>
