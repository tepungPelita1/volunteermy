<x-app-layout>
    <x-slot name="header">
        <x-greeting />
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Review listings</h1>
        <p class="text-muted">Scraped listings and listings from organisations wait here until you approve them.</p>
    </x-slot>

    {{-- Status tabs: each one is a link with ?status=... ; counts come from the controller --}}
    <nav class="mb-5 flex gap-7 border-b border-line" aria-label="Listing status">
        @foreach (\App\Models\Opportunity::STATUSES as $tab)
            <a href="{{ route('admin.dashboard', ['status' => $tab]) }}"
               @class([
                   '-mb-px flex items-center gap-2 pb-3 capitalize',
                   'border-b-2 border-ink font-bold' => $status === $tab,
                   'text-muted hover:text-ink' => $status !== $tab,
               ])
               @if ($status === $tab) aria-current="page" @endif>
                {{ $tab }}
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs',
                    'bg-ink text-white' => $status === $tab,
                    'bg-hover' => $status !== $tab,
                ])>{{ $counts[$tab] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Filters: a plain GET form, so the filters end up in the URL --}}
    <form method="GET" action="{{ route('admin.dashboard') }}" class="mb-5 flex flex-wrap items-center gap-3">
        <input type="hidden" name="status" value="{{ $status }}">

        <x-text-input name="search" :value="request('search')" placeholder="Search title or organiser"
                      class="h-11 w-64 text-[15px]" aria-label="Search title or organiser" />

        <select name="source" aria-label="Source"
                class="h-11 rounded-md border-field bg-white pl-4 pr-10 text-[15px] focus:border-ink focus:ring-1 focus:ring-ink">
            <option value="">All sources</option>
            <option value="organisations" @selected(request('source') === 'organisations')>Posted by organisations</option>
            @foreach ($sources as $source)
                <option value="{{ $source->id }}" @selected(request('source') == $source->id)>{{ $source->name }}</option>
            @endforeach
        </select>

        <select name="category" aria-label="Category"
                class="h-11 rounded-md border-field bg-white pl-4 pr-10 text-[15px] focus:border-ink focus:ring-1 focus:ring-ink">
            <option value="">All categories</option>
            @foreach ($categories as $slug => $label)
                <option value="{{ $slug }}" @selected(request('category') === $slug)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">
            Filter
        </button>
        @if (request()->hasAny(['search', 'source', 'category']))
            <a href="{{ route('admin.dashboard', ['status' => $status]) }}" class="text-[15px] text-muted underline hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[860px] text-left text-sm">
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
                @forelse ($opportunities as $opportunity)
                    <tr class="border-t border-line align-top hover:bg-hover">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">{{ $opportunity->title }}</div>
                            <div class="text-muted">{{ $opportunity->organiser }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($opportunity->organisation)
                                <a href="{{ route('admin.organisations.show', $opportunity->organisation) }}" class="underline">Organisation</a>
                            @else
                                {{ $opportunity->source?->name }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $opportunity->start_at->format('d M Y, g:ia') }}</td>
                        <td class="px-4 py-3.5">
                            {{ $opportunity->location_text }}
                            @if (is_null($opportunity->lat))
                                <div class="text-xs text-danger">Not geocoded</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">{{ $categories[$opportunity->category] ?? $opportunity->category }}</td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex rounded-md border border-line px-2 py-0.5 text-xs font-medium capitalize">{{ $opportunity->status }}</span>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-start gap-2">
                                <a href="{{ route('admin.opportunities.edit', $opportunity) }}"
                                   class="inline-flex h-9 items-center rounded-md border border-field px-3 font-semibold hover:border-ink">Edit</a>

                                {{-- Approve / reject: tiny forms, because changing data must not be a GET link --}}
                                @if ($opportunity->status !== 'approved')
                                    <form method="POST" action="{{ route('admin.opportunities.status', $opportunity) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="approved">
                                        <button class="inline-flex h-9 items-center rounded-md bg-ink px-3 font-semibold text-white hover:bg-black">Approve</button>
                                    </form>
                                @endif
                                @if ($opportunity->status !== 'rejected' && $opportunity->organisation_id)
                                    {{-- Organisation listing: a reason is required, so the button opens a small form --}}
                                    <details class="w-56">
                                        <summary class="inline-flex h-9 cursor-pointer list-none items-center rounded-md border border-field px-3 font-semibold text-danger hover:border-danger">Reject</summary>
                                        <form method="POST" action="{{ route('admin.opportunities.status', $opportunity) }}" class="mt-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <textarea name="rejection_reason" rows="3" maxlength="500" required placeholder="Why? The organisation will see this."
                                                      aria-label="Reason for rejecting {{ $opportunity->title }}"
                                                      class="w-full rounded-md border-field text-sm focus:border-ink focus:ring-1 focus:ring-ink"></textarea>
                                            <button class="mt-1 inline-flex h-9 items-center rounded-md border border-danger px-3 font-semibold text-danger">Send rejection</button>
                                        </form>
                                    </details>
                                @elseif ($opportunity->status !== 'rejected')
                                    <form method="POST" action="{{ route('admin.opportunities.status', $opportunity) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="inline-flex h-9 items-center rounded-md border border-field px-3 font-semibold text-danger hover:border-danger">Reject</button>
                                    </form>
                                @endif

                                {{-- Delete: only on the Rejected tab (reject first, then remove for good).
                                     HTML forms only send GET/POST, so @method('DELETE') fakes the verb --}}
                                @if ($opportunity->status === 'rejected')
                                    <form method="POST" action="{{ route('admin.opportunities.destroy', $opportunity) }}"
                                          onsubmit="return confirm('Delete this listing for good? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="inline-flex h-9 items-center rounded-md px-2 font-semibold text-danger hover:underline"
                                                aria-label="Delete {{ $opportunity->title }}">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="7" class="px-4 py-12 text-center text-muted">
                            No {{ $status }} listings{{ request()->hasAny(['search', 'source', 'category']) ? ' match these filters' : '' }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">
        {{ $opportunities->links() }}
    </div>
</x-app-layout>
