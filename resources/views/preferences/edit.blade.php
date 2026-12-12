<x-app-layout>
    <x-slot name="header">
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Preferences</h1>
        <p class="text-[15px] text-muted">Tell us where you are and what you like. We use this to pick your top 10.</p>
    </x-slot>

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-line bg-subtle px-5 py-3 text-[15px] font-medium" role="status">
            {{ session('status') }}
        </div>
    @endif

    {{-- Alpine state: town dropdown fills lat/lng; the radius number follows the slider. --}}
    <form method="POST" action="{{ route('preferences.update') }}" class="max-w-4xl"
          x-data="{
              towns: @js($locations),
              name: @js(old('location_name', $preference?->location_name ?? '')),
              lat: @js(old('lat', $preference?->lat ?? '')),
              lng: @js(old('lng', $preference?->lng ?? '')),
              radius: @js((int) old('radius_km', $preference?->radius_km ?? 25)),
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
          }">
        @csrf
        @method('PUT')

        {{-- Row: Location --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Location</h2>
                <p class="mt-1 text-sm text-muted">The centre of your search circle.</p>
            </div>
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <select name="location_name" x-model="name" @change="pickTown()"
                            class="h-[52px] min-w-[240px] rounded-md border-field bg-white pl-[22px] pr-10 text-base focus:border-ink focus:ring-1 focus:ring-ink">
                        <option value="">Choose a town</option>
                        @foreach ($locations as $town => $coords)
                            <option value="{{ $town }}" @selected(old('location_name', $preference?->location_name) === $town)>{{ $town }}</option>
                        @endforeach
                        {{-- Shown only after "Use my location" --}}
                        <option value="My location" x-show="name === 'My location'" @selected(old('location_name', $preference?->location_name) === 'My location')>My location</option>
                    </select>

                    {{-- Browsers only allow geolocation on HTTPS or localhost, so hide it elsewhere --}}
                    <template x-if="geoOk">
                        <button type="button" @click="useMyLocation()"
                                class="inline-flex h-[52px] items-center rounded-md border border-field px-6 font-semibold hover:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-ink">
                            Use my location
                        </button>
                    </template>
                </div>
                <p x-show="geoError" x-text="geoError" class="text-sm text-danger"></p>

                <div class="grid max-w-md grid-cols-2 gap-3">
                    <label class="block">
                        <span class="mb-1.5 block text-sm text-muted">Latitude</span>
                        <x-text-input name="lat" x-model="lat" :value="old('lat', $preference?->lat)" inputmode="decimal" class="w-full" />
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm text-muted">Longitude</span>
                        <x-text-input name="lng" x-model="lng" :value="old('lng', $preference?->lng)" inputmode="decimal" class="w-full" />
                    </label>
                </div>
                <x-input-error :messages="$errors->get('lat')" />
                <x-input-error :messages="$errors->get('lng')" />
            </div>
        </div>

        {{-- Row: Travel radius --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Travel radius</h2>
                <p class="mt-1 text-sm text-muted">How far you are willing to travel.</p>
            </div>
            <div class="max-w-md">
                <div class="mb-2 text-2xl font-bold tracking-tight"><span x-text="radius"></span> km</div>
                <input type="range" name="radius_km" min="5" max="50" step="5" x-model="radius" value="{{ old('radius_km', $preference?->radius_km ?? 25) }}"
                       class="w-full accent-ink" aria-label="Travel radius in km">
                <div class="mt-1 flex justify-between text-sm text-muted"><span>5 km</span><span>50 km</span></div>
                <x-input-error :messages="$errors->get('radius_km')" />
            </div>
        </div>
      
        {{-- Row: Max hours --}}
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Max hours per week</h2>
                <p class="mt-1 text-sm text-muted">Optional. 1 to 40 hours.</p>
            </div>
            <div class="max-w-[160px]">
                <x-text-input name="max_hours" type="number" min="1" max="40"
                              :value="old('max_hours', $preference?->max_hours)" class="w-full" />
                <x-input-error :messages="$errors->get('max_hours')" class="mt-2" />
            </div>
        </div>


        {{-- Row: Causes --}}
        @php $picked = old('categories', $preference?->categories ?? []); @endphp
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Causes</h2>
                <p class="mt-1 text-sm text-muted">Pick at least one.</p>
            </div>
            <div>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($categories as $slug => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="categories[]" value="{{ $slug }}" class="peer sr-only"
                                   @checked(in_array($slug, $picked))>
                            <span class="inline-flex h-11 items-center rounded-md border border-field px-5 text-[15px] font-medium transition hover:border-ink peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-ink peer-focus-visible:ring-offset-2">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('categories')" class="mt-2" />
            </div>
        </div>

        {{-- Row: Free days --}}
        @php $freeDays = old('available_days', $preference?->available_days ?? []); @endphp
        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Free days</h2>
                <p class="mt-1 text-sm text-muted">Days you can volunteer.</p>
            </div>
            <div>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($days as $value => $label)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="available_days[]" value="{{ $value }}" class="peer sr-only"
                                   @checked(in_array($value, $freeDays))>
                            <span class="inline-flex h-11 w-16 items-center justify-center rounded-md border border-field text-[15px] font-medium transition hover:border-ink peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-ink peer-focus-visible:ring-offset-2">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('available_days')" class="mt-2" />
            </div>
        </div>

        {{-- Save on the right --}}
        <div class="flex justify-end border-t border-divider pt-7">
            <x-primary-button>Save preferences</x-primary-button>
        </div>
    </form>
</x-app-layout>
