{{-- Browse all (logged in): same list as the landing page, but inside the app layout so the sidebar stays.
     Data comes from OpportunityController@browse --}}
<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Browse all</h1>
        <p class="text-[15px] text-muted">Every upcoming listing, not just the ones near you.</p>
    </x-slot>

    @include('opportunities._list')
</x-app-layout>
