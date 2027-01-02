{{-- One form for both create and edit: $opportunity->exists tells them apart --}}
@php
    $row = 'grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10';
    $select = 'h-[52px] w-full rounded-md border-field bg-white pl-[22px] pr-10 text-base focus:border-ink focus:ring-1 focus:ring-ink';
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('org.opportunities.index') }}" class="mb-3 inline-block text-sm text-muted hover:text-ink">&larr; Back to my listings</a>
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">{{ $opportunity->exists ? 'Edit listing' : 'Post a listing' }}</h1>
        <p class="text-[15px] text-muted">
            {{ $opportunity->status === 'approved'
                ? 'This listing is public now. Saving hides it until an admin approves the changes.'
                : 'An admin checks it before volunteers can see it.' }}
        </p>
        @if ($opportunity->rejection_reason)
            <p class="mt-3 text-[15px] text-danger">Reason from the admin: {{ $opportunity->rejection_reason }}</p>
        @endif
    </x-slot>

    <form method="POST" class="max-w-4xl"
          action="{{ $opportunity->exists ? route('org.opportunities.update', $opportunity) : route('org.opportunities.store') }}">
        @csrf
        @if ($opportunity->exists)
            @method('PUT')
        @endif

        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Activity</h2>
                <p class="mt-1 text-sm text-muted">Say what volunteers will do and what to bring.</p>
            </div>
            <div class="space-y-4">
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Title</span>
                    <x-text-input name="title" :value="old('title', $opportunity->title)" class="w-full" required maxlength="255" />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Description</span>
                    <textarea name="description" rows="5" required maxlength="3000"
                              class="w-full rounded-md border-field bg-white px-[22px] py-3 text-base focus:border-ink focus:ring-1 focus:ring-ink">{{ old('description', $opportunity->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </label>
                <label class="block max-w-sm">
                    <span class="mb-1.5 block text-sm text-muted">Cause</span>
                    <select name="category" required class="{{ $select }}">
                        <option value="">Choose one</option>
                        @foreach ($categories as $slug => $label)
                            <option value="{{ $slug }}" @selected(old('category', $opportunity->category) === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category')" class="mt-2" />
                </label>
            </div>
        </div>

        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">When and who</h2>
                <p class="mt-1 text-sm text-muted">Malaysia time.</p>
            </div>
            <div class="grid max-w-xl gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Start</span>
                    <x-text-input type="datetime-local" name="start_at" class="w-full" required
                                  :value="old('start_at', $opportunity->start_at?->format('Y-m-d\TH:i'))" />
                    <x-input-error :messages="$errors->get('start_at')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Minimum age (optional)</span>
                    <x-text-input type="number" name="min_age" min="0" max="100" class="w-full" :value="old('min_age', $opportunity->min_age)" />
                    <x-input-error :messages="$errors->get('min_age')" class="mt-2" />
                </label>
            </div>
        </div>

        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Where</h2>
                <p class="mt-1 text-sm text-muted">Search the address, then check the pin. Volunteers' distance is measured from the pin.</p>
            </div>
            {{-- Choosing a result fills an empty Place and picks the nearest town; choosing a town moves the pin to its centre --}}
            <div class="grid max-w-xl gap-4 sm:grid-cols-2"
                 x-data="{
                     towns: @js($towns),
                     name: @js(old('place', $place) ?? ''),
                     town: @js(old('town', $town) ?? ''),
                     lat: @js(old('lat', $opportunity->lat) ?? ''),
                     lng: @js(old('lng', $opportunity->lng) ?? ''),
                     place: @js(old('place', $place) ?? ''),
                     nearestTown(spot) {
                         const gap = (t) => Math.hypot(this.towns[t].lat - spot.lat, this.towns[t].lng - spot.lng);
                         return Object.keys(this.towns).reduce((best, t) => gap(t) < gap(best) ? t : best);
                     },
                 }"
                 @place-chosen="town = nearestTown($event.detail); if (! place && $event.detail.address) place = $event.detail.address.split(', ')[0]">
                <div class="sm:col-span-2">
                    <x-map-picker />
                    <input type="hidden" name="lat" x-model="lat" value="{{ old('lat', $opportunity->lat) }}">
                    <input type="hidden" name="lng" x-model="lng" value="{{ old('lng', $opportunity->lng) }}">
                    <x-input-error :messages="$errors->first('lat') ?: $errors->first('lng')" class="mt-2" />
                </div>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Place</span>
                    <x-text-input name="place" x-model="place" :value="old('place', $place)" class="w-full" required maxlength="150" placeholder="e.g. Dewan MBSA" />
                    <x-input-error :messages="$errors->get('place')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Nearest town</span>
                    <select name="town" x-model="town" @change="if (towns[town]) { lat = towns[town].lat; lng = towns[town].lng }" required class="{{ $select }}">
                        <option value="">Choose one</option>
                        @foreach (array_keys($towns) as $name)
                            <option value="{{ $name }}" @selected(old('town', $town) === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('town')" class="mt-2" />
                </label>
            </div>
        </div>

        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Registration link</h2>
                <p class="mt-1 text-sm text-muted">Volunteers sign up here. A Google Form link is fine.</p>
            </div>
            <div>
                <x-text-input type="url" name="registration_url" :value="old('registration_url', $opportunity->registration_url)" class="w-full" required maxlength="255" placeholder="https://" aria-label="Registration link" />
                <x-input-error :messages="$errors->get('registration_url')" class="mt-2" />
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-divider pt-7">
            <a href="{{ route('org.opportunities.index') }}" class="inline-flex h-[52px] items-center rounded-md border border-field px-6 font-semibold hover:border-ink">Cancel</a>
            <x-primary-button>Send for review</x-primary-button>
        </div>
    </form>
</x-app-layout>
