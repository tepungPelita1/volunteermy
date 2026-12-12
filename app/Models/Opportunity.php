<?php

namespace App\Models;

use Database\Factories\OpportunityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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

    // Same listing from the same source = same hash, so it is saved only once.
    public static function makeHash(int $sourceId, string $title, string $startAt, string $organiser): string
    {
        return sha1($sourceId.'|'.$title.'|'.$startAt.'|'.$organiser);
    }
}
