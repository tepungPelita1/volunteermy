<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Review listings</h1>
        <p class="text-muted">Scraped listings wait here until you approve them.</p>
    </x-slot>

    <!-- Status tabs (static for now; real counts come in Phase 4) -->
    <div class="mb-5 flex gap-7 border-b border-line">
        <span class="-mb-px flex items-center gap-2 border-b-2 border-ink pb-3 font-bold">
            Pending <span class="rounded-full bg-ink px-2 py-0.5 text-xs text-white">0</span>
        </span>
        <span class="flex items-center gap-2 pb-3 text-muted">
            Approved <span class="rounded-full bg-hover px-2 py-0.5 text-xs">0</span>
        </span>
        <span class="flex items-center gap-2 pb-3 text-muted">
            Rejected <span class="rounded-full bg-hover px-2 py-0.5 text-xs">0</span>
        </span>
    </div>

    <!-- Table shell -->
    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Listing</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Source</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Date</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Location</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Category</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Status</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-t border-line">
                    <td colspan="7" class="px-4 py-12 text-center text-muted">
                        No listings yet. They appear here after the scraper runs.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-app-layout>
