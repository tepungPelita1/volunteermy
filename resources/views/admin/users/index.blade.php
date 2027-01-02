{{-- Everyone with an account. The third column changes with the role tab. --}}
@php
    $detailHeading = ['' => 'Details', 'volunteer' => 'Preferences', 'organisation' => 'Organisation', 'admin' => null][$role];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Users</h1>
        <p class="text-muted">Everyone with an account.</p>
    </x-slot>

    {{-- Role tabs: links with ?role=... ; the search is kept --}}
    <nav class="mb-5 flex gap-7 overflow-x-auto border-b border-line" aria-label="User role">
        @foreach ($tabs as $value => $label)
            <a href="{{ route('admin.users', array_filter(['role' => $value, 'search' => request('search')])) }}"
               @class([
                   'flex shrink-0 items-center gap-2 border-b-2 pb-3',
                   'border-ink font-bold' => $role === $value,
                   'border-transparent text-muted hover:text-ink' => $role !== $value,
               ])
               @if ($role === $value) aria-current="page" @endif>
                {{ $label }}
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs',
                    'bg-ink text-white' => $role === $value,
                    'bg-hover' => $role !== $value,
                ])>{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.users') }}" role="search" class="mb-5 flex flex-wrap items-center gap-3">
        @if ($role)
            <input type="hidden" name="role" value="{{ $role }}">
        @endif
        <x-text-input type="search" name="search" :value="request('search')" placeholder="Search by email"
                      class="h-11 w-80 max-w-full text-[15px]" aria-label="Search users by email" />
        <button type="submit" class="inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">Search</button>
        @if (request('search'))
            <a href="{{ route('admin.users', array_filter(['role' => $role])) }}" class="text-[15px] text-muted underline hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Name</th>
                    @if (! $role)
                        <th scope="col" class="px-4 py-3.5 font-bold">Role</th>
                    @endif
                    @if ($detailHeading)
                        <th scope="col" class="px-4 py-3.5 font-bold">{{ $detailHeading }}</th>
                    @endif
                    <th scope="col" class="px-4 py-3.5 font-bold">Joined</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-t border-line align-top hover:bg-hover">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold">{{ $user->name }}</div>
                            <div class="text-muted">{{ $user->email }}</div>
                        </td>
                        @if (! $role)
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-md border px-2 py-0.5 text-xs font-medium capitalize',
                                    'border-ink bg-ink text-white' => $user->isAdmin(),
                                    'border-cat-yellow bg-cat-yellow' => $user->isOrganisation(),
                                    'border-line' => $user->isVolunteer(),
                                ])>{{ $user->role }}</span>
                            </td>
                        @endif
                        @if ($detailHeading)
                            <td class="px-4 py-3.5">
                                @if ($user->organisation)
                                    {{-- The certificate and the decision live on the Organisations page --}}
                                    <a href="{{ route('admin.organisations.show', $user->organisation) }}" class="font-semibold underline">{{ $user->organisation->name }}</a>
                                    <div class="capitalize text-muted">{{ $user->organisation->status }}</div>
                                @elseif ($user->isVolunteer() && $user->preference)
                                    {{ $user->preference->location_name ?? 'Custom location' }}, {{ $user->preference->radius_km }} km
                                @elseif ($user->isVolunteer())
                                    <span class="text-muted">Preferences not set yet</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        @endif
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $user->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="4" class="px-4 py-12 text-center text-muted">No users{{ request('search') ? ' match this search' : ' here yet' }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">
        {{ $users->links() }}
    </div>
</x-app-layout>
