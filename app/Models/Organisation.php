<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'name', 'registration_type', 'registration_no', 'certificate_path',
    'phone', 'website', 'description', 'status', 'rejection_reason', 'reviewed_at',
])]
class Organisation extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected'];

    // Where a Malaysian organisation can be registered
    public const REGISTRATION_TYPES = [
        'ros' => 'ROS (Registrar of Societies)',
        'ssm' => 'SSM (Companies Commission)',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Listings this organisation posted itself
    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }
}
