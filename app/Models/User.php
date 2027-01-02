<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOrganisation(): bool
    {
        return $this->role === 'organisation';
    }

    public function isVolunteer(): bool
    {
        return ! $this->isAdmin() && ! $this->isOrganisation();
    }

    // Route name of each role's home page (used after login and by the logo)
    public function homeRoute(): string
    {
        return match (true) {
            $this->isAdmin() => 'admin.dashboard',
            $this->isOrganisation() => 'org.dashboard',
            default => 'dashboard',
        };
    }

    public function organisation(): HasOne
    {
        return $this->hasOne(Organisation::class);
    }

    // Deleting the account also deletes the uploaded certificate (the database row goes by cascade)
    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            $user->notifications()->delete();     // no foreign key on this table, so clean up here

            if ($user->organisation) {
                Storage::disk('local')->delete($user->organisation->certificate_path);
            }
        });
    }

    public function preference(): HasOne
    {
        return $this->hasOne(VolunteerPreference::class);
    }

    // Listings this volunteer saved (heart). Pivot table: saved_opportunities.
    public function savedOpportunities(): BelongsToMany
    {
        return $this->belongsToMany(Opportunity::class, 'saved_opportunities')->withTimestamps();
    }

    // True when this user saved the listing. Uses the loaded relation, so a page
    // full of cards runs one query, not one per card.
    public function hasSaved(Opportunity $opportunity): bool
    {
        return $this->savedOpportunities->contains($opportunity);
    }

    // Listings this volunteer plans to attend. Pivot table: calendar_entries.
    public function calendarOpportunities(): BelongsToMany
    {
        return $this->belongsToMany(Opportunity::class, 'calendar_entries')->withTimestamps();
    }

    // True when this listing is in the user's calendar.
    public function inCalendar(Opportunity $opportunity): bool
    {
        return $this->calendarOpportunities->contains($opportunity);
    }

    // Other listings in the calendar on the same date (listings have no end time, so we compare days).
    public function clashesWith(Opportunity $opportunity): Collection
    {
        return $this->calendarOpportunities()
            ->where('status', 'approved')
            ->whereKeyNot($opportunity->id)
            ->whereDate('start_at', $opportunity->start_at->toDateString())
            ->orderBy('start_at')
            ->get();
    }
}
