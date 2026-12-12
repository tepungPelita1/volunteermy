<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Sources</h1>
        <p class="text-muted">The sites the scraper reads listings from.</p>
    </x-slot>

    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Source</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Status</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Listings</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Last scraped</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sources as $source)
                    <tr class="border-t border-line align-top hover:bg-hover">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">{{ $source->name }}</div>
                            <a href="{{ $source->base_url }}" target="_blank" rel="noopener" class="text-muted underline hover:text-ink">{{ $source->base_url }}</a>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($source->active)
                                <span class="inline-flex rounded-md bg-[#E3F7E9] px-2 py-0.5 text-xs font-medium text-[#1F7A45]">Active</span>
                            @else
                                <span class="inline-flex rounded-md bg-subtle px-2 py-0.5 text-xs font-medium text-muted">Paused</span>
                            @endif
                        </td>
                        {{-- opportunities_count comes from withCount() in the controller --}}
                        <td class="px-4 py-3.5">{{ $source->opportunities_count }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            {{ $source->last_scraped_at?->diffForHumans() ?? 'Never' }}
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="4" class="px-4 py-12 text-center text-muted">No sources yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
