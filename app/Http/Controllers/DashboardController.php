<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Services\FuzzyRanker;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Fuzzy set -> words shown on the card ("Why this match")
    public const WHY_DISTANCE = ['near' => 'Near you', 'medium' => 'Short trip', 'far' => 'Edge of your radius'];
    public const WHY_TIME = ['soon' => 'Happening soon', 'upcoming' => 'In the next few weeks', 'later' => 'Later on'];

    // GET /dashboard (?tab=top or ?tab=nearby)
    public function index(Request $request, FuzzyRanker $ranker)
    {
        // Admins and organisations have their own pages; send them there
        if (! $request->user()->isVolunteer()) {
            return redirect()->route($request->user()->homeRoute());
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

            // "Why this match": strongest fuzzy sets in plain words, plus whether it is one of their causes
            $why = $ranker->explain($opportunity->distance_km, $preference->radius_km, $daysLeft);
            $opportunity->why = array_values(array_filter([
                self::WHY_DISTANCE[$why['distance']],
                self::WHY_TIME[$why['time']],
                in_array($opportunity->category, $preference->categories ?? []) ? 'Your cause' : null,
            ]));
        }

        // Step 2 (PHP): keep the volunteer's causes and free days, then rank and take 10
        $top = $nearby
            ->filter(fn ($o) => in_array($o->category, $preference->categories ?? []))
            ->filter(fn ($o) => in_array(strtolower($o->start_at->format('D')), $preference->available_days ?? []))
            // Best score first; on a tie the nearest (to 0.1 km, as shown on the card), then the earliest start
            ->sortBy([
                ['score', 'desc'],
                fn ($a, $b) => round($a->distance_km, 1) <=> round($b->distance_km, 1),
                ['start_at', 'asc'],
            ])
            // A repeating activity takes one place only: its best date. The other dates stay in All nearby
            ->unique(fn ($o) => $o->title.'|'.$o->organiser.'|'.$o->location_text)
            ->take(10)
            ->values();

        return view('dashboard', compact('preference', 'tab', 'top', 'nearby'));
    }
}
