<x-app-layout>
    <x-slot name="header">
        <x-greeting />
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Top 10 near you</h1>
        @if ($preference)
            {{-- One-line summary of the saved preferences --}}
            <p class="text-[15px] text-muted">
                Within {{ $preference->radius_km }} km of {{ $preference->location_name ?? 'your location' }}
                · {{ count($preference->categories ?? []) }} {{ Str::plural('cause', count($preference->categories ?? [])) }}
                · {{ collect($preference->available_days)->map(fn ($d) => ucfirst($d))->join(', ') }}
                · <a href="{{ route('preferences.edit') }}" class="text-ink underline">Edit preferences</a>
            </p>
        @else
            <p class="text-[15px] text-muted">Set your location, radius, causes and free days to get matched.</p>
        @endif
    </x-slot>

    @if (! $preference)
        <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
            <h2 class="text-lg font-bold tracking-tight">Set your preferences first</h2>
            <p class="mx-auto mt-2 max-w-md text-[15px] text-muted">
                We need your location and travel radius to find opportunities near you.
            </p>
            <a href="{{ route('preferences.edit') }}"
               class="mt-6 inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">
                Set preferences
            </a>
        </div>
    @else
        {{-- Tabs: plain links with ?tab=... --}}
        @php $list = $tab === 'nearby' ? $nearby : $top; @endphp
        <nav class="mb-7 flex gap-8 border-b border-divider text-[15px]" aria-label="Dashboard view">
            @foreach (['top' => ['Top 10', $top->count()], 'nearby' => ['All nearby', $nearby->count()]] as $key => [$name, $count])
                <a href="{{ route('dashboard', ['tab' => $key]) }}"
                   @class([
                       '-mb-px flex items-center gap-2 pb-3',
                       'border-b-2 border-ink font-semibold' => $tab === $key,
                       'text-muted hover:text-ink' => $tab !== $key,
                   ])
                   @if ($tab === $key) aria-current="page" @endif>
                    {{ $name }}
                    <span @class([
                        'inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-xs',
                        'bg-ink text-white' => $tab === $key,
                        'bg-hover' => $tab !== $key,
                    ])>{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        @if ($tab === 'nearby')
            <p class="-mt-3 mb-6 text-sm text-muted">Every approved listing inside your radius, closest first. Causes and free days are not applied here.</p>
        @endif

        @if ($list->isEmpty())
            <div class="rounded-xl border border-dashed border-field px-6 py-14 text-center">
                <h2 class="text-lg font-bold tracking-tight">No matches yet</h2>
                <p class="mx-auto mt-2 max-w-md text-[15px] text-muted">
                    Nothing fits your radius, causes and free days right now. Try a bigger radius or more causes.
                </p>
                <a href="{{ route('preferences.edit') }}" class="mt-4 inline-block text-[15px] underline">Edit preferences</a>
            </div>
        @else
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($list as $opportunity)
                    <x-opportunity-card :opportunity="$opportunity" :rank="$tab === 'top' ? $loop->iteration : null" />
                @endforeach
            </div>
        @endif
    @endif
</x-app-layout>
