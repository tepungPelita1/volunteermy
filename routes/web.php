<?php

use App\Http\Controllers\Admin\OpportunityController as AdminOpportunityController;
use App\Http\Controllers\Admin\OrganisationController as AdminOrganisationController;
use App\Http\Controllers\Admin\ScrapeLogController;
use App\Http\Controllers\Admin\SourceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\Org\OpportunityController as OrgOpportunityController;
use App\Http\Controllers\Org\OrganisationController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedOpportunityController;
use Illuminate\Support\Facades\Route;

// Phase 6: public browsing (guests can look; Top 10 and preferences need an account).
// The landing page itself lists every published opportunity with filters.
Route::get('/', [OpportunityController::class, 'index'])->name('home');
Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');

// Phase 5: top 10 near you (Haversine radius filter + fuzzy ranking)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Phase 3: volunteer preferences (location, radius, causes, free days)
    Route::get('/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

    // Address -> coordinates (JSON), used by the map on the preferences and listing forms
    Route::get('/geocode', GeocodeController::class)->middleware('throttle:20,1')->name('geocode');

    // Browse all inside the app layout (sidebar stays); guests use the landing page instead
    Route::get('/browse', [OpportunityController::class, 'browse'])->name('browse');

    // Save (heart): pivot table saved_opportunities
    Route::get('/saved', [SavedOpportunityController::class, 'index'])->name('saved.index');
    Route::post('/opportunities/{opportunity}/save', [SavedOpportunityController::class, 'store'])->name('saved.store');
    Route::delete('/opportunities/{opportunity}/save', [SavedOpportunityController::class, 'destroy'])->name('saved.destroy');

    // Phase 10: calendar (pivot table calendar_entries)
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/opportunities/{opportunity}/calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('/opportunities/{opportunity}/calendar', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    // Phase 11: the bell
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::patch('/notifications', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{id}', [NotificationController::class, 'read'])->name('notifications.read');
});

// Phase 7: organisations sign up here, then wait for the admin's review
Route::middleware('guest')->group(function () {
    Route::get('/register/organisation', [OrganisationController::class, 'create'])->name('register.organisation');
    Route::post('/register/organisation', [OrganisationController::class, 'store']);
});
Route::middleware(['auth', 'organisation'])->prefix('org')->name('org.')->group(function () {
    Route::get('/', [OrganisationController::class, 'show'])->name('dashboard');
    Route::get('/edit', [OrganisationController::class, 'edit'])->name('edit');
    Route::put('/', [OrganisationController::class, 'update'])->name('update');

    // Phase 8: the organisation's own listings (approved organisations only)
    Route::resource('opportunities', OrgOpportunityController::class)->except('show')->middleware('organisation:approved');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Phase 4: review scraped listings (list, edit, approve/reject)
    Route::get('/', [AdminOpportunityController::class, 'index'])->name('dashboard');
    Route::get('/opportunities/{opportunity}/edit', [AdminOpportunityController::class, 'edit'])->name('opportunities.edit');
    Route::put('/opportunities/{opportunity}', [AdminOpportunityController::class, 'update'])->name('opportunities.update');
    Route::patch('/opportunities/{opportunity}/status', [AdminOpportunityController::class, 'updateStatus'])->name('opportunities.status');
    Route::delete('/opportunities/{opportunity}', [AdminOpportunityController::class, 'destroy'])->name('opportunities.destroy');

    // Sources: full CRUD (index, create, store, edit, update, destroy) + On/Off
    Route::resource('sources', SourceController::class)->except('show');
    Route::patch('/sources/{source}/toggle', [SourceController::class, 'toggle'])->name('sources.toggle');

    // Phase 7: review organisations (list, details, certificate, approve/reject)
    Route::get('/organisations', [AdminOrganisationController::class, 'index'])->name('organisations.index');
    Route::get('/organisations/{organisation}', [AdminOrganisationController::class, 'show'])->name('organisations.show');
    Route::get('/organisations/{organisation}/certificate', [AdminOrganisationController::class, 'certificate'])->name('organisations.certificate');
    Route::patch('/organisations/{organisation}/status', [AdminOrganisationController::class, 'updateStatus'])->name('organisations.status');

    // Phase 6: read-only admin pages (scrape logs + statistics, users)
    Route::get('/scrape-logs', [ScrapeLogController::class, 'index'])->name('scrape-logs');
    Route::get('/users', [UserController::class, 'index'])->name('users');
});

require __DIR__.'/auth.php';
