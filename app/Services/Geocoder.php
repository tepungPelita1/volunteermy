<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Geocoding: an address in words -> coordinates, using a REST API.
 *
 * API   : Nominatim (OpenStreetMap), free, no key. We send GET ?q=..., it answers with JSON.
 * Rules : at most 1 request per second, and keep the answers (cache) instead of asking twice.
 */
class Geocoder
{
    // Returns up to 5 places: [['name' => ..., 'address' => ..., 'lat' => ..., 'lng' => ...], ...]
    public function search(string $address): array
    {
        $address = Str::lower(Str::squish($address));

        // Same address again within 30 days: answer from our cache, no request to the API
        return Cache::remember('geocode:'.sha1($address), now()->addDays(30), fn () => $this->ask($address));
    }

    private function ask(string $address): array
    {
        // One request per second for the whole site, not per user
        $places = RateLimiter::attempt('geocoder', 1, fn () => Http::withUserAgent(config('services.osm.user_agent'))
            ->timeout(8)
            ->get(config('services.osm.search_url'), [
                'q' => $address,
                'format' => 'jsonv2',
                'countrycodes' => 'my',      // Malaysia only
                'accept-language' => 'ms',
                'limit' => 5,
            ])
            ->throw()
            ->json(), 1);

        if (! is_array($places)) {
            throw new RuntimeException('Geocoder is busy or gave an unreadable answer');
        }

        return array_map(function (array $place) {
            $parts = explode(', ', $place['display_name']);

            return [
                'name' => Str::limit(implode(', ', array_slice($parts, 0, 2)), 97), // "Seksyen 7, Shah Alam"
                'address' => $place['display_name'],
                'lat' => round((float) $place['lat'], 7),
                'lng' => round((float) $place['lon'], 7),   // the API says "lon", our columns say "lng"
            ];
        }, $places);
    }
}
