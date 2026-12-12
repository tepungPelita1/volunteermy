<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;

class OpportunityController extends Controller
{
    // GET /opportunities/{opportunity}: details page for volunteers.
    // Only approved listings are public; pending/rejected give 404.
    public function show(Request $request, Opportunity $opportunity)
    {
        abort_unless($opportunity->status === 'approved', 404);

        $preference = $request->user()->preference;

        // Distance from the volunteer's saved location (same Haversine scope)
        $distanceKm = $preference
            ? Opportunity::whereKey($opportunity->id)
                ->withinRadius($preference->lat, $preference->lng, 20000) // no limit
                ->value('distance_km')
            : null;

        return view('opportunities.show', [
            'opportunity' => $opportunity,
            'distanceKm' => $distanceKm,
            'categories' => config('categories'),
        ]);
    }
}
