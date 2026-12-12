{{-- Saved listings. $saved comes from SavedOpportunityController@index --}}
<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Saved</h1>
        <p class="text-[15px] text-muted">Listings you marked with the heart. Tap it again to remove one.</p>
    </x-slot>

    @if ($saved->isEmpty())
        <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
            <h2 class="text-lg font-bold tracking-tight">Nothing saved yet</h2>
            <p class="mx-auto mt-2 max-w-md text-[15px] text-muted">
                Press the heart on any listing to keep it here for later.
            </p>
            <a href="{{ route('home') }}#opportunities"
               class="mt-6 inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">
                Browse listings
            </a>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($saved as $opportunity)
                <x-opportunity-card :opportunity="$opportunity" />
            @endforeach
        </div>
    @endif
</x-app-layout>
