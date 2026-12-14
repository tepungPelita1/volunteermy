<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Sources</h1>
                <p class="text-muted">The sites the scraper reads listings from.</p>
            </div>
            <a href="{{ route('admin.sources.create') }}"
               class="inline-flex h-11 items-center rounded-md bg-ink px-5 font-semibold text-white hover:bg-black">+ Add source</a>
        </div>
    </x-slot>

    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Source</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Status</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Listings</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Last scraped</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sources as $source)
                    <tr class="border-t border-line align-top hover:bg-hover">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">{{ $source->name }}</div>
                            <a href="{{ $source->base_url }}" target="_blank" rel="noopener" class="break-all text-muted underline hover:text-ink">{{ $source->base_url }}</a>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($source->active)
                                <span class="inline-flex rounded-md bg-[#E3F7E9] px-2 py-0.5 text-xs font-medium text-[#1F7A45]">On</span>
                            @else
                                <span class="inline-flex rounded-md bg-subtle px-2 py-0.5 text-xs font-medium text-muted">Off</span>
                            @endif
                        </td>
                        {{-- opportunities_count comes from withCount() in the controller --}}
                        <td class="px-4 py-3.5">{{ $source->opportunities_count }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            {{ $source->last_scraped_at?->diffForHumans() ?? 'Never' }}
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.sources.edit', $source) }}"
                                   class="inline-flex h-9 items-center rounded-md border border-field px-3 font-semibold hover:border-ink">Edit</a>
                                <form method="POST" action="{{ route('admin.sources.toggle', $source) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="inline-flex h-9 items-center rounded-md border border-field px-3 font-semibold hover:border-ink">
                                        {{ $source->active ? 'Turn off' : 'Turn on' }}
                                    </button>
                                </form>
                                {{-- Delete: cascadeOnDelete on opportunities.source_id removes this source's listings too,
                                     so the confirm box says how many will go --}}
                                <form method="POST" action="{{ route('admin.sources.destroy', $source) }}"
                                      onsubmit="return confirm('Delete {{ addslashes($source->name) }} and its {{ $source->opportunities_count }} listing(s) for good?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="inline-flex h-9 items-center rounded-md px-2 font-semibold text-danger hover:underline">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="5" class="px-4 py-12 text-center text-muted">No sources yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
