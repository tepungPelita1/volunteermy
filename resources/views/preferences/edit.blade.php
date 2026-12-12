<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Preferences</h1>
        <p class="text-[15px] text-muted">We use these to pick your top 10.</p>
    </x-slot>

    @php
        $picked = old('categories', $preference?->categories ?? []);
        $freeDays = old('available_days', $preference?->available_days ?? []);
        // Same row layout everywhere: label column 220px, controls in one column capped at 28rem
        $row = 'grid gap-3 border-t border-divider py-6 md:grid-cols-[220px_minmax(0,28rem)] md:gap-10';
    @endphp

    {{-- Alpine state: town dropdown fills lat/lng, radius number follows the slider,
         and the save bar summary updates as chips are ticked. --}}
    <form method="POST" action="{{ route('preferences.update') }}" class="max-w-3xl"
          x-data="{
              towns: @js($locations),
              name: @js(old('location_name', $preference?->location_name ?? '')),
              lat: @js(old('lat', $preference?->lat ?? '')),
              lng: @js(old('lng', $preference?->lng ?? '')),
              radius: @js((int) old('radius_km', $preference?->radius_km ?? 25)),
              causes: @js(array_values($picked)),
              days: @js(array_values($freeDays)),
              dayLabels: @js($days),
              showCoords: @js($errors->hasAny(['lat', 'lng'])),
              geoOk: window.isSecureContext && 'geolocation' in navigator,
              geoError: '',
              pickTown() {
                  const t = this.towns[this.name];
                  if (t) { this.lat = t.lat; this.lng = t.lng; }
              },
              useMyLocation() {
                  this.geoError = '';
                  navigator.geolocation.getCurrentPosition(
                      (pos) => {
                          this.lat = pos.coords.latitude.toFixed(7);
                          this.lng = pos.coords.longitude.toFixed(7);
                          this.name = 'My location';
                      },
                      () => { this.geoError = 'Could not get your location. Pick a town instead.'; }
                  );
              },
              summary() {
                  const place = this.name || 'your location';
                  const n = this.causes.length;
                  const d = Object.keys(this.dayLabels).filter(k => this.days.includes(k)).map(k => this.dayLabels[k]).join(', ') || 'no days';
                  return `Within ${this.radius} km of ${place} · ${n} ${n === 1 ? 'cause' : 'causes'} · ${d}`;
              },
          }">
        @csrf
        @method('PUT')

        {{-- ===== Where ===== --}}
        <p class="mb-1 mt-2 text-sm font-semibold text-muted">Where</p>

        {{-- Location: town picks the coordinates; raw lat/lng stay hidden behind "Edit coordinates" --}}
        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Location</h2>
                <p class="mt-1 text-sm text-muted">The centre of your search circle.</p>
            </div>
            <div>
                <select name="location_name" x-model="name" @change="pickTown()"
                        class="h-12 w-full rounded-md border-field bg-white pl-4 pr-10 text-base focus:border-ink focus:ring-1 focus:ring-ink">
                    <option value="">Choose a town</option>
                    @foreach ($locations as $town => $coords)
                        <option value="{{ $town }}" @selected(old('location_name', $preference?->location_name) === $town)>{{ $town }}</option>
                    @endforeach
                    {{-- Shown only after "Use my location" --}}
                    <option value="My location" x-show="name === 'My location'" @selected(old('location_name', $preference?->location_name) === 'My location')>My location</option>
                </select>

                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                    <span class="inline-flex items-center gap-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <span x-text="lat && lng ? `${lat}, ${lng}` : 'No coordinates yet'"></span>
                    </span>
                    <button type="button" @click="showCoords = ! showCoords" class="font-medium text-ink underline"
                            x-text="showCoords ? 'Hide coordinates' : 'Edit coordinates'" :aria-expanded="showCoords"></button>
                    {{-- Browsers only allow geolocation on HTTPS or localhost, so hide it elsewhere --}}
                    <template x-if="geoOk">
                        <button type="button" @click="useMyLocation()" class="font-medium text-ink underline">Use my location</button>
                    </template>
                </div>
                <p x-show="geoError" x-text="geoError" class="mt-2 text-sm text-danger"></p>

                {{-- Still part of the form (submitted even when hidden); x-show only hides them --}}
                <div x-show="showCoords" x-cloak class="mt-3 grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="mb-1.5 block text-sm text-muted">Latitude</span>
                        <x-text-input name="lat" x-model="lat" :value="old('lat', $preference?->lat)" inputmode="decimal" class="h-11 w-full" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm text-muted">Longitude</span>
                        <x-text-input name="lng" x-model="lng" :value="old('lng', $preference?->lng)" inputmode="decimal" class="h-11 w-full" />
                    </label>
                </div>
                <x-input-error :messages="$errors->get('lat')" class="mt-2" />
                <x-input-error :messages="$errors->get('lng')" class="mt-2" />
            </div>
        </div>

        {{-- Travel radius --}}
        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Travel radius</h2>
                <p class="mt-1 text-sm text-muted">How far you are willing to travel.</p>
            </div>
            <div>
                <div class="mb-2 flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold tracking-tight" x-text="radius">{{ old('radius_km', $preference?->radius_km ?? 25) }}</span>
                    <span class="text-sm text-muted">km</span>
                </div>
                <input type="range" name="radius_km" min="5" max="50" step="5" x-model="radius" value="{{ old('radius_km', $preference?->radius_km ?? 25) }}"
                       class="w-full accent-ink" aria-label="Travel radius in km">
                <div class="mt-1 flex justify-between text-sm text-muted"><span>5</span><span>25</span><span>50 km</span></div>
                <x-input-error :messages="$errors->get('radius_km')" class="mt-2" />
            </div>
        </div>

        {{-- ===== What ===== --}}
        <p class="mb-1 mt-8 text-sm font-semibold text-muted">What</p>

        {{-- Causes: equal-width chips in 2 columns, colour dot matches the card cover --}}
        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Causes</h2>
                <p class="mt-1 text-sm text-muted">Pick at least one.</p>
            </div>
            <div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($categories as $slug => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="categories[]" value="{{ $slug }}" x-model="causes" class="peer sr-only"
                                   @checked(in_array($slug, $picked))>
                            <span class="flex h-10 items-center gap-2.5 rounded-md border border-field px-3 text-[14px] font-medium transition hover:border-ink peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-ink peer-focus-visible:ring-offset-2">
                                <span class="{{ \App\Models\Opportunity::CATEGORY_COLOURS[$slug] ?? 'bg-subtle' }} h-2.5 w-2.5 shrink-0 rounded-sm" aria-hidden="true"></span>
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('categories')" class="mt-2" />
            </div>
        </div>

        {{-- ===== When ===== --}}
        <p class="mb-1 mt-8 text-sm font-semibold text-muted">When</p>

        {{-- Free days: 7 equal boxes in one row --}}
        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Free days</h2>
                <p class="mt-1 text-sm text-muted">Days you can volunteer.</p>
            </div>
            <div>
                <div class="grid grid-cols-7 gap-1.5">
                    @foreach ($days as $value => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="available_days[]" value="{{ $value }}" x-model="days" class="peer sr-only"
                                   @checked(in_array($value, $freeDays))>
                            <span class="flex h-10 items-center justify-center rounded-md border border-field text-[14px] font-medium transition hover:border-ink peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-ink peer-focus-visible:ring-offset-2">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('available_days')" class="mt-2" />
            </div>
        </div>

        {{-- Max hours: optional, empty = no limit --}}
        <div class="{{ $row }}">
            <div>
                <h2 class="font-semibold">Max hours a week</h2>
                <p class="mt-1 text-sm text-muted">Optional. Leave empty for no limit.</p>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <x-text-input name="max_hours" type="number" min="1" max="40" placeholder="No limit"
                                  :value="old('max_hours', $preference?->max_hours)" class="h-11 w-32" />
                    <span class="text-sm text-muted">hours</span>
                </div>
                <x-input-error :messages="$errors->get('max_hours')" class="mt-2" />
            </div>
        </div>

        {{-- Save bar: sticks to the bottom of the screen while scrolling, with a live summary --}}
        <div class="sticky bottom-0 -mx-1 mt-6 flex flex-wrap items-center gap-4 border-t border-line bg-white/95 px-1 py-4 backdrop-blur">
            <p class="min-w-0 flex-1 text-sm text-muted" x-text="summary()"></p>
            <x-primary-button>Save preferences</x-primary-button>
        </div>
    </form>
</x-app-layout>
