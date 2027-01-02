{{-- Address search + map. Must sit inside an x-data that has name, lat and lng (radius is optional: draws the circle). --}}
<div data-map-picker x-data="mapPicker(@js(route('geocode', absolute: false)), @js(config('services.osm.tile_url')))">
    <div class="flex gap-2">
        {{-- No name attribute: only the chosen place is saved, not the words typed here --}}
        <x-text-input type="search" x-model="query" @keydown.enter.prevent="search()" maxlength="150"
                      class="min-w-0 flex-1" placeholder="e.g. Seksyen 7, Shah Alam" aria-label="Search an address" />
        <button type="button" @click="search()" :disabled="searching"
                class="h-[52px] shrink-0 rounded-md border border-field px-5 font-semibold hover:border-ink disabled:opacity-50"
                x-text="searching ? 'Searching' : 'Search'">Search</button>
    </div>

    <ul x-show="results.length" x-cloak class="mt-2 divide-y divide-divider rounded-md border border-field">
        <template x-for="place in results" :key="place.address + place.lat">
            <li>
                <button type="button" @click="choose(place)" class="block w-full px-4 py-2.5 text-left hover:bg-subtle">
                    <span class="block text-[15px] font-medium" x-text="place.name"></span>
                    <span class="block text-sm text-muted" x-text="place.address"></span>
                </button>
            </li>
        </template>
    </ul>
    <p x-show="message" x-cloak x-text="message" class="mt-2 text-sm text-danger" role="status"></p>

    {{-- Extra controls from the form, e.g. "Use my location" on the preferences page --}}
    {{ $slot }}

    {{-- "isolate" keeps Leaflet's layers under the page's own menus --}}
    <div x-ref="map" class="isolate mt-3 h-64 w-full rounded-md border border-field bg-subtle"></div>
    <p class="mt-2 text-sm text-muted">Click the map or drag the pin to correct the spot.</p>
</div>
