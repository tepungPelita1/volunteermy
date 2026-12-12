<?php

namespace App\Models;

use Database\Factories\OpportunityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'source_id', 'title', 'organiser', 'description', 'start_at',
    'location_text', 'lat', 'lng', 'category', 'registration_url',
    'source_url', 'status', 'hash', 'min_age',
])]
class Opportunity extends Model
{
    /** @use HasFactory<OpportunityFactory> */
    use HasFactory;

    // Review flow: scraper saves as pending, admin approves or rejects.
    public const STATUSES = ['pending', 'approved', 'rejected'];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    // Geofencing: adds a distance_km column and keeps rows inside the radius.
    // What the public can see: approved by an admin and not happened yet.
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'approved')->where('start_at', '>', now());
    }

    // Haversine written as plain SQL (works on MySQL, MariaDB and SQLite):
    //   a = sin²(Δlat/2) + cos(lat1)·cos(lat2)·sin²(Δlng/2)
    //   d = 2 · 6371 · asin(√a)       (6371 = Earth radius in km)
    public function scopeWithinRadius(Builder $query, float $lat, float $lng, int $radiusKm): Builder
    {
        $haversine = '(2 * 6371 * ASIN(SQRT('
            .'POWER(SIN(RADIANS(lat - ?) / 2), 2) + '
            .'COS(RADIANS(?)) * COS(RADIANS(lat)) * POWER(SIN(RADIANS(lng - ?) / 2), 2)'
            .')))';
        $bindings = [$lat, $lat, $lng];

        return $query
            ->select('opportunities.*')
            ->selectRaw("$haversine AS distance_km", $bindings)
            ->whereRaw("$haversine <= ?", [...$bindings, $radiusKm]);
    }

    // Same listing from the same source = same hash, so it is saved only once.
    public static function makeHash(int $sourceId, string $title, string $startAt, string $organiser): string
    {
        return sha1($sourceId.'|'.$title.'|'.$startAt.'|'.$organiser);
    }
}
