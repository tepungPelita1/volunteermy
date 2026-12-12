<?php

use App\Http\Controllers\Admin\OpportunityController as AdminOpportunityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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

    // Phase 5: opportunity details (button there redirects to the organiser's site)
    Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Phase 4: review scraped listings (list, edit, approve/reject)
    Route::get('/', [AdminOpportunityController::class, 'index'])->name('dashboard');
    Route::get('/opportunities/{opportunity}/edit', [AdminOpportunityController::class, 'edit'])->name('opportunities.edit');
    Route::put('/opportunities/{opportunity}', [AdminOpportunityController::class, 'update'])->name('opportunities.update');
    Route::patch('/opportunities/{opportunity}/status', [AdminOpportunityController::class, 'updateStatus'])->name('opportunities.status');

    Route::get('/users', function () {
        return 'User list coming soon';
    })->name('users');
});

require __DIR__.'/auth.php';
