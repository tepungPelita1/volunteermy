<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-1.5 text-[34px] font-bold tracking-tight">Users</h1>
        <p class="text-muted">Everyone with an account, and whether volunteers have set their preferences.</p>
    </x-slot>

    <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-subtle text-[13px] text-muted">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-bold">Name</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Role</th>
                    <th scope="col" class="px-4 py-3.5 font-bold">Preferences</th>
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
                        <td class="px-4 py-3.5">
                            <span @class([
                                'inline-flex rounded-md px-2 py-0.5 text-xs font-medium capitalize',
                                'bg-ink text-white' => $user->isAdmin(),
                                'border border-line' => ! $user->isAdmin(),
                            ])>{{ $user->role }}</span>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($user->isAdmin())
                                <span class="text-muted">-</span>
                            @elseif ($user->preference)
                                {{ $user->preference->location_name ?? 'Custom location' }}, {{ $user->preference->radius_km }} km
                            @else
                                <span class="text-muted">Not set yet</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $user->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line">
                        <td colspan="4" class="px-4 py-12 text-center text-muted">No users yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">
        {{ $users->links() }}
    </div>
</x-app-layout>
