@php
    $user = Auth::user();
    // Initials for the avatar circle, e.g. "Nur Aisyah" -> "NA"
    $initials = collect(explode(' ', $user->name))
        ->filter()
        ->take(2)
        ->map(fn ($word) => strtoupper(substr($word, 0, 1)))
        ->join('');
@endphp

<aside x-data="{ open: false }" class="border-b border-divider md:sticky md:top-0 md:flex md:h-screen md:w-60 md:shrink-0 md:flex-col md:border-b-0 md:border-r">
    <!-- Logo + mobile menu button -->
    <div class="flex items-center justify-between px-[18px] py-5 md:pt-[26px]">
        <div class="flex flex-col gap-1.5">
            <a href="{{ route($user->homeRoute()) }}" class="flex items-center gap-2.5 px-2.5 text-lg font-bold tracking-tight">
                <x-application-logo />
                VolunteerMY
            </a>
            @if ($user->isAdmin())
                <span class="ml-[39px] self-start rounded-full bg-ink px-2.5 py-0.5 text-xs font-bold text-white">Admin</span>
            @elseif ($user->isOrganisation())
                <span class="ml-[39px] self-start rounded-full bg-ink px-2.5 py-0.5 text-xs font-bold text-white">Organisation</span>
            @endif
        </div>

        @unless ($user->isAdmin())
            <x-notification-bell :dropdown="false" class="ml-auto mr-2 md:hidden" />
        @endunless
        <button type="button" @click="open = ! open" class="rounded-full p-2 md:hidden" aria-label="Toggle menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <path :class="{ 'hidden': open }" d="M4 6h16M4 12h16M4 18h16" />
                <path :class="{ 'hidden': ! open }" class="hidden" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Menu: always visible on desktop, toggled on mobile -->
    <div :class="{ 'flex': open, 'hidden': ! open }" class="hidden flex-1 flex-col gap-7 px-[18px] pb-[26px] pt-2 md:flex">
        <nav class="flex flex-col gap-0.5">
            @if ($user->isAdmin())
                <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard', 'admin.opportunities.*')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11l2 2 4-4"/><rect x="4" y="3" width="16" height="18" rx="2"/></svg>
                    Review
                </x-nav-link>
                <x-nav-link :href="route('admin.sources.index')" :active="request()->routeIs('admin.sources.*')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>
                    Sources
                </x-nav-link>
                <x-nav-link :href="route('admin.organisations.index')" :active="request()->routeIs('admin.organisations.*')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5l8-2v18M12 9h8v12M2 21h20"/></svg>
                    Organisations
                </x-nav-link>
                <x-nav-link :href="route('admin.scrape-logs')" :active="request()->routeIs('admin.scrape-logs')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                    Scrape logs
                </x-nav-link>
                <x-nav-link :href="route('admin.users')" :active="request()->routeIs('admin.users')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2 20c1-4 4-5.5 7-5.5s6 1.5 7 5.5M16 4a3.5 3.5 0 0 1 0 7M18 14.5c2 .6 3.5 2.3 4 5.5"/></svg>
                    Users
                </x-nav-link>
                {{-- Statistics live at the top of the scrape logs page --}}
                <x-nav-link :href="route('admin.scrape-logs').'#stats'">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                    Statistics
                </x-nav-link>
            @elseif ($user->isOrganisation())
                <x-nav-link :href="route('org.dashboard')" :active="request()->routeIs('org.dashboard', 'org.edit')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5l8-2v18M12 9h8v12M2 21h20"/></svg>
                    My organisation
                </x-nav-link>
                @if ($user->organisation?->status === 'approved')
                    <x-nav-link :href="route('org.opportunities.index')" :active="request()->routeIs('org.opportunities.*')">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                        My listings
                    </x-nav-link>
                @endif
            @else
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                    Top 10
                </x-nav-link>
                {{-- Same list as the landing page, but inside this layout --}}
                <x-nav-link :href="route('browse')" :active="request()->routeIs('browse')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                    Browse all
                </x-nav-link>
                <x-nav-link :href="route('saved.index')" :active="request()->routeIs('saved.*')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
                    Saved
                </x-nav-link>
                <x-nav-link :href="route('calendar.index')" :active="request()->routeIs('calendar.*')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                    Calendar
                </x-nav-link>
            @endif
        </nav>

        <div>
            <div class="px-2.5 pb-2 text-sm font-semibold">Account</div>
            <nav class="flex flex-col gap-0.5">
                @if ($user->isVolunteer())
                    <x-nav-link :href="route('preferences.edit')" :active="request()->routeIs('preferences.*')">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>
                        Preferences
                    </x-nav-link>
                @endif
                <x-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
                    Profile
                </x-nav-link>
            </nav>
        </div>

        <!-- Signed-in user + log out -->
        <div class="mt-auto flex items-center gap-2.5 px-2.5 text-sm">
            <span class="flex h-[30px] w-[30px] items-center justify-center rounded-full bg-ink text-xs font-bold text-white">{{ $initials }}</span>
            <span class="flex-1 truncate font-medium">{{ $user->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex rounded-full p-1 text-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-ink" aria-label="Log out" title="Log out">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                </button>
            </form>
        </div>
    </div>
</aside>
