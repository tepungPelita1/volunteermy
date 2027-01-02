<?php

namespace App\Models;

use Database\Factories\OpportunityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable([
    'source_id', 'organisation_id', 'title', 'organiser', 'description', 'start_at',
    'location_text', 'lat', 'lng', 'category', 'registration_url',
    'source_url', 'status', 'hash', 'min_age', 'image_url', 'rejection_reason',
])]
class Opportunity extends Model
{
    /** @use HasFactory<OpportunityFactory> */
    use HasFactory;

    // Review flow: scraper saves as pending, admin approves or rejects.
    public const STATUSES = ['pending', 'approved', 'rejected'];

    // Category -> Tailwind colour class (design.md: colour blocks). Used by the card cover and the preferences chips.
    public const CATEGORY_COLOURS = [
        'community' => 'bg-cat-green', 'environment' => 'bg-cat-green',
        'education' => 'bg-cat-blue', 'disability-inclusion' => 'bg-cat-blue',
        'children-youth' => 'bg-cat-yellow', 'animals' => 'bg-cat-yellow',
        'hunger' => 'bg-cat-orange', 'disaster' => 'bg-cat-orange',
        'health' => 'bg-cat-pink',
        'elderly' => 'bg-cat-purple',
    ];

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

    // Volunteers who put this listing in their calendar (other side of User::calendarOpportunities)
    public function calendarUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'calendar_entries')->withTimestamps();
    }

    // Set when an organisation posted the listing itself (then source_id is null)
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    // Card cover photo, used as $opportunity->cover_image.
    // Listing's own photo if it has one, otherwise the photo for its cause.
    protected function coverImage(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->image_url) {
                return $this->category_image;
            }

            // Full URLs (admin / scraper) stay as they are; seeded local paths like /images/x.jpg get the site URL
            return Str::startsWith($this->image_url, ['http://', 'https://']) ? $this->image_url : asset($this->image_url);
        });
    }

    // Generic photo for the cause: public/images/categories/{slug}.jpg ($opportunity->category_image)
    protected function categoryImage(): Attribute
    {
        return Attribute::get(fn () => asset("images/categories/{$this->category}.jpg"));
    }

    // Volunteers who saved this listing (other side of User::savedOpportunities)
    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_opportunities')->withTimestamps();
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

    // Same listing from the same origin = same hash, so it is saved only once.
    // $origin: the source id for scraped listings, "org-5" for one posted by organisation 5.
    public static function makeHash(int|string $origin, string $title, string $startAt, string $organiser): string
    {
        return sha1($origin.'|'.$title.'|'.$startAt.'|'.$organiser);
    }
}
