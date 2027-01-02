<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;

class SavedOpportunityController extends Controller
{
    // GET /saved: the volunteer's saved listings, newest save first
    public function index(Request $request)
    {
        $saved = $request->user()
            ->savedOpportunities()
            ->where('status', 'approved')          // hide listings an admin later rejected
            ->orderByPivot('created_at', 'desc')
            ->get();

        return view('saved.index', ['saved' => $saved]);
    }

    // POST /opportunities/{opportunity}/save: add a row to the pivot table
    public function store(Request $request, Opportunity $opportunity)
    {
        abort_unless($opportunity->status === 'approved', 404);

        // syncWithoutDetaching = attach only if not already saved (no duplicate row)
        $request->user()->savedOpportunities()->syncWithoutDetaching([$opportunity->id]);

        return back()->with('status', 'Saved. Find it under Saved.');
    }

    // DELETE /opportunities/{opportunity}/save: remove the row from the pivot table
    public function destroy(Request $request, Opportunity $opportunity)
    {
        $request->user()->savedOpportunities()->detach($opportunity->id);

        return back()->with('status', 'Removed from saved.');
    }
}
