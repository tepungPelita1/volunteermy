<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Services\FuzzyRanker;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // GET /dashboard (?tab=top or ?tab=nearby)
    public function index(Request $request, FuzzyRanker $ranker)
    {
        // Admins have their own panel; send them there
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $preference = $request->user()->preference;
        $tab = $request->query('tab') === 'nearby' ? 'nearby' : 'top';

        // No preferences yet: the view shows a "set your preferences" prompt
        if (! $preference) {
            return view('dashboard', ['preference' => null, 'tab' => $tab, 'top' => collect(), 'nearby' => collect()]);
        }

        // Step 1 (SQL): approved, still upcoming, inside the radius (Haversine)
        $nearby = Opportunity::query()
            ->where('status', 'approved')
            ->where('start_at', '>', now())
            ->withinRadius($preference->lat, $preference->lng, $preference->radius_km)
            ->orderBy('distance_km')
            ->get();

        // Step 3 (fuzzy): give every nearby listing a suitability score 0-100
        foreach ($nearby as $opportunity) {
            $daysLeft = now()->diffInHours($opportunity->start_at) / 24;
            $opportunity->score = $ranker->score($opportunity->distance_km, $preference->radius_km, $daysLeft);
        }

        // Step 2 (PHP): keep the volunteer's causes and free days, then rank and take 10
        $top = $nearby
            ->filter(fn ($o) => in_array($o->category, $preference->categories ?? []))
            ->filter(fn ($o) => in_array(strtolower($o->start_at->format('D')), $preference->available_days ?? []))
            ->sortBy([['score', 'desc'], ['distance_km', 'asc']])
            ->take(10)
            ->values();

        return view('dashboard', compact('preference', 'tab', 'top', 'nearby'));
    }
}
