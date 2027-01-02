{{-- The organisation's own listings. Data from Org\OpportunityController@index --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">My listings</h1>
                <p class="text-muted">Volunteers see a listing after an admin approves it.</p>
            </div>
            <a href="{{ route('org.opportunities.create') }}" class="inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">Post a listing</a>
        </div>
    </x-slot>

    @if ($opportunities->isEmpty())
        <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
            <h2 class="text-lg font-bold tracking-tight">No listings yet</h2>
            <p class="mx-auto mt-2 max-w-md text-[15px] text-muted">Post your first activity to reach volunteers near you.</p>
        </div>
    @else
        <ul class="max-w-5xl divide-y divide-divider border-y border-divider">
            @foreach ($opportunities as $opportunity)
                <li class="flex flex-wrap items-center gap-4 py-5">
                    <div class="min-w-0 flex-1 basis-72">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="font-semibold">{{ $opportunity->title }}</h2>
                            <span @class([
                                'rounded-md px-2 py-0.5 text-xs font-semibold capitalize',
                                'bg-[#FFF4CC] text-[#7A5B00]' => $opportunity->status === 'pending',
                                'bg-[#E3F7E9] text-[#1F7A45]' => $opportunity->status === 'approved',
                                'bg-[#FDE7E1] text-[#9A3412]' => $opportunity->status === 'rejected',
                            ])>{{ $opportunity->status }}</span>
                        </div>
                        <p class="mt-1 text-sm text-muted">{{ $opportunity->start_at->format('D, j M Y · g:i A') }} · {{ $opportunity->location_text }}</p>
                        @if ($opportunity->status === 'rejected' && $opportunity->rejection_reason)
                            <p class="mt-1 text-sm text-danger">Reason: {{ $opportunity->rejection_reason }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 text-sm font-semibold">
                        @if ($opportunity->status === 'approved')
                            <a href="{{ route('opportunities.show', $opportunity) }}" class="inline-flex h-11 items-center rounded-md px-3 underline">View</a>
                        @endif
                        <a href="{{ route('org.opportunities.edit', $opportunity) }}" aria-label="Edit {{ $opportunity->title }}"
                           class="inline-flex h-11 items-center rounded-md border border-field px-4 hover:border-ink">{{ $opportunity->status === 'rejected' ? 'Fix and resend' : 'Edit' }}</a>
                        <form method="POST" action="{{ route('org.opportunities.destroy', $opportunity) }}"
                              onsubmit="return confirm('Delete this listing for good? Volunteers will lose it from their calendars too.')">
                            @csrf
                            @method('DELETE')
                            <button class="inline-flex h-11 items-center rounded-md px-3 text-danger hover:underline" aria-label="Delete {{ $opportunity->title }}">Delete</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-5">{{ $opportunities->links() }}</div>
    @endif
</x-app-layout>
