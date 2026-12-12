<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Scrape logs</h1>
        <p class="text-muted">Platform numbers, then every scraper run with its errors.</p>
    </x-slot>

    {{-- Statistics: one card per number from the controller's $stats array --}}
    <section id="stats" aria-label="Statistics" class="mb-9 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($stats as $label => $value)
            <div class="rounded-xl border border-line p-5">
                <p class="text-[13px] text-muted">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold tracking-tight">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </section>

    <h2 class="mb-4 text-xl font-bold tracking-tight">Runs</h2>
    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Started</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Source</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Took</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Saved</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Failed</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Errors</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="border-t border-line align-top hover:bg-hover">
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $log->started_at->format('d M Y, g:ia') }}</td>
                        <td class="px-4 py-3.5 font-semibold">{{ $log->source->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            {{ $log->finished_at ? $log->started_at->diffForHumans($log->finished_at, true) : 'Running' }}
                        </td>
                        <td class="px-4 py-3.5">{{ $log->successes }}</td>
                        <td @class(['px-4 py-3.5', 'font-semibold text-danger' => $log->failures > 0])>{{ $log->failures }}</td>
                        <td class="px-4 py-3.5 text-muted">{{ $log->errors ?? '-' }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="6" class="px-4 py-12 text-center text-muted">The scraper has not run yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">
        {{ $logs->links() }}
    </div>
</x-app-layout>
