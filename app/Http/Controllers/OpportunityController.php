<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OpportunityController extends Controller
{
    // GET / (landing page): every published listing, open to guests.
    // Filters: ?category=hunger and ?state=Selangor
    public function index(Request $request)
    {
        // States for the dropdown, taken from the end of location_text ("Shah Alam, Selangor" -> "Selangor")
        $states = Opportunity::published()
            ->pluck('location_text')
            ->map(fn ($text) => trim(Str::afterLast($text, ',')))
            ->unique()
            ->sort()
            ->values();

        $opportunities = Opportunity::published()
            ->when($request->query('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->query('state'), fn ($q, $state) => $q->where('location_text', 'like', "%{$state}"))
            ->orderBy('start_at')
            ->paginate(12)
            ->withQueryString()
            ->fragment('opportunities'); // page links jump back to the list section

        return view('welcome', [
            'opportunities' => $opportunities,
            'states' => $states,
            'categories' => config('categories'),
        ]);
    }

    // GET /opportunities/{opportunity}: details page, open to guests.
    // Only approved listings are public; pending/rejected give 404.
    public function show(Request $request, Opportunity $opportunity)
    {
        abort_unless($opportunity->status === 'approved', 404);

        // Guests have no user, so ?-> gives null and the distance is skipped
        $preference = $request->user()?->preference;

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
