<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Organisations</h1>
        <p class="text-muted">Check the certificate before you approve an organisation.</p>
    </x-slot>

    <nav class="mb-5 flex gap-7 border-b border-line" aria-label="Organisation status">
        @foreach (\App\Models\Organisation::STATUSES as $tab)
            <a href="{{ route('admin.organisations.index', array_filter(['status' => $tab, 'search' => request('search')])) }}"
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

    <form method="GET" action="{{ route('admin.organisations.index') }}" role="search" class="mb-5 flex flex-wrap items-center gap-3">
        <input type="hidden" name="status" value="{{ $status }}">
        <x-text-input type="search" name="search" :value="request('search')" placeholder="Search by email"
                      class="h-11 w-80 max-w-full text-[15px]" aria-label="Search organisations by email" />
        <button type="submit" class="inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">Search</button>
        @if (request('search'))
            <a href="{{ route('admin.organisations.index', ['status' => $status]) }}" class="text-[15px] text-muted underline hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[680px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Organisation</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Registration</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Contact</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Sent on</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($organisations as $organisation)
                    <tr class="border-t border-line align-top hover:bg-hover">
                        <td class="px-4 py-3.5 font-semibold">{{ $organisation->name }}</td>
                        <td class="px-4 py-3.5"><span class="uppercase">{{ $organisation->registration_type }}</span> · {{ $organisation->registration_no }}</td>
                        <td class="px-4 py-3.5">
                            <div>{{ $organisation->user->name }}</div>
                            <div class="text-muted">{{ $organisation->user->email }}</div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $organisation->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-3.5">
                            <a href="{{ route('admin.organisations.show', $organisation) }}" aria-label="Open {{ $organisation->name }}"
                               @class([
                                   'inline-flex h-9 items-center rounded-md border px-3 font-semibold hover:border-ink',
                                   'border-cat-yellow bg-cat-yellow' => $status === 'pending',
                                   'border-field' => $status !== 'pending',
                               ])>{{ $status === 'pending' ? 'Review' : 'Open' }}</a>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="5" class="px-4 py-12 text-center text-muted">No {{ $status }} organisations{{ request('search') ? ' match this search' : '' }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $organisations->links() }}</div>
</x-app-layout>
