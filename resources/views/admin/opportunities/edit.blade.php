<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.dashboard', ['status' => $opportunity->status]) }}" class="mb-3 inline-block text-sm text-muted hover:text-ink">&larr; Back to listings</a>
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Edit listing</h1>
        <p class="text-[15px] text-muted">
            {{ $opportunity->organisation ? 'Posted by an organisation.' : 'Fix anything the scraper got wrong.' }} Status:
            <span class="font-semibold capitalize text-ink">{{ $opportunity->status }}</span>
            @if ($opportunity->organisation)
                &middot; from <a href="{{ route('admin.organisations.show', $opportunity->organisation) }}" class="underline hover:text-ink">{{ $opportunity->organisation->name }}</a>
            @else
                &middot; from {{ $opportunity->source?->name }}
                &middot; <a href="{{ $opportunity->source_url }}" target="_blank" rel="noopener" class="underline hover:text-ink">original page</a>
            @endif
        </p>
    </x-slot>

    <form method="POST" action="{{ route('admin.opportunities.update', $opportunity) }}" class="max-w-4xl">
        @csrf
        @method('PUT')

        {{-- Row: Basic info --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Listing</h2>
                <p class="mt-1 text-sm text-muted">What volunteers see on the card.</p>
            </div>
            <div class="space-y-4">
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Title</span>
                    <x-text-input name="title" :value="old('title', $opportunity->title)" class="w-full" required />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Organiser</span>
                    <x-text-input name="organiser" :value="old('organiser', $opportunity->organiser)" class="w-full" required />
                    <x-input-error :messages="$errors->get('organiser')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Description</span>
                    <textarea name="description" rows="4"
                              class="w-full rounded-md border-field bg-white px-[22px] py-3 text-base text-ink focus:border-ink focus:ring-1 focus:ring-ink">{{ old('description', $opportunity->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </label>
            </div>
        </div>

        {{-- Row: Date and category --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">When and what</h2>
                <p class="mt-1 text-sm text-muted">Start time, cause and minimum age.</p>
            </div>
            <div class="grid max-w-xl gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Start</span>
                    {{-- datetime-local wants "2026-12-20T09:00" --}}
                    <x-text-input type="datetime-local" name="start_at" class="w-full" required
                                  :value="old('start_at', $opportunity->start_at->format('Y-m-d\TH:i'))" />
                    <x-input-error :messages="$errors->get('start_at')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Category</span>
                    <select name="category"
                            class="h-[52px] w-full rounded-md border-field bg-white pl-[22px] pr-10 text-base focus:border-ink focus:ring-1 focus:ring-ink">
                        @foreach ($categories as $slug => $label)
                            <option value="{{ $slug }}" @selected(old('category', $opportunity->category) === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Minimum age (optional)</span>
                    <x-text-input type="number" name="min_age" min="0" max="100" class="w-full"
                                  :value="old('min_age', $opportunity->min_age)" />
                    <x-input-error :messages="$errors->get('min_age')" class="mt-2" />
                </label>
            </div>
        </div>

        {{-- Row: Location --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Location</h2>
                <p class="mt-1 text-sm text-muted">Lat/lng is used for the radius search. Empty = not geocoded.</p>
            </div>
            <div class="space-y-4">
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Address / place</span>
                    <x-text-input name="location_text" :value="old('location_text', $opportunity->location_text)" class="w-full" required />
                    <x-input-error :messages="$errors->get('location_text')" class="mt-2" />
                </label>
                <div class="grid max-w-md grid-cols-2 gap-3">
                    <label class="block">
                        <span class="mb-1.5 block text-sm text-muted">Latitude</span>
                        <x-text-input name="lat" :value="old('lat', $opportunity->lat)" inputmode="decimal" class="w-full" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm text-muted">Longitude</span>
                        <x-text-input name="lng" :value="old('lng', $opportunity->lng)" inputmode="decimal" class="w-full" />
                    </label>
                </div>
                <x-input-error :messages="$errors->get('lat')" />
                <x-input-error :messages="$errors->get('lng')" />
            </div>
        </div>

        {{-- Row: Registration link --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Registration link</h2>
                <p class="mt-1 text-sm text-muted">Volunteers are sent here to sign up.</p>
            </div>
            <div>
                <x-text-input type="url" name="registration_url" :value="old('registration_url', $opportunity->registration_url)" class="w-full" required />
                <x-input-error :messages="$errors->get('registration_url')" class="mt-2" />
            </div>
        </div>

        {{-- Row: Image (optional; empty = the cause photo is used) --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Image</h2>
                <p class="mt-1 text-sm text-muted">Optional link to the listing's photo. Leave empty to use the cause photo.</p>
            </div>
            <div>
                <x-text-input type="url" name="image_url" :value="old('image_url', $opportunity->image_url)" class="w-full" placeholder="https://..." />
                <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
                <img src="{{ $opportunity->cover_image }}" alt="" class="mt-3 h-28 w-48 rounded-md object-cover">
                <p class="mt-1 text-[13px] text-muted">Current cover</p>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-divider pt-7">
            <a href="{{ route('admin.dashboard', ['status' => $opportunity->status]) }}"
               class="inline-flex h-[52px] items-center rounded-md border border-field px-6 font-semibold hover:border-ink">Cancel</a>
            <x-primary-button>Save changes</x-primary-button>
        </div>
    </form>
</x-app-layout>
