<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    // GET /calendar?month=2027-01: month grid + upcoming list
    public function index(Request $request)
    {
        // App timezone is UTC, so ask for Malaysia's date
        $today = now('Asia/Kuala_Lumpur')->toDateString();

        // Unknown ?month= values fall back to the current month
        $month = (string) $request->query('month');
        $month = preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $month) ? $month : substr($today, 0, 7);
        $month = Carbon::parse("{$month}-01");

        // Full weeks, Monday to Sunday, that cover the month
        $days = CarbonPeriod::create(
            $month->copy()->startOfWeek(Carbon::MONDAY),
            $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
        );

        $entries = $request->user()
            ->calendarOpportunities()
            ->where('status', 'approved')          // hide listings an admin later rejected
            ->orderBy('start_at')
            ->get();

        return view('calendar.index', [
            'month' => $month,
            'days' => $days,
            'today' => $today,
            // ['sat', 'sun'] from Preferences, shown in green
            'freeDays' => $request->user()->preference?->available_days ?? [],
            // ['2027-01-09' => [listing, listing], ...]: 2 or more on one date = clash
            'byDate' => $entries->groupBy(fn ($entry) => $entry->start_at->toDateString()),
            'upcoming' => $entries->filter(fn ($entry) => $entry->start_at->toDateString() >= $today),
        ]);
    }

    // POST /opportunities/{opportunity}/calendar: add a row to the pivot table
    public function store(Request $request, Opportunity $opportunity)
    {
        abort_unless($opportunity->status === 'approved' && $opportunity->start_at->isFuture(), 404);

        $user = $request->user();
        $clash = $user->clashesWith($opportunity)->first();

        // A clash is only a warning: the "Add anyway" button sends confirm=1
        if ($clash && ! $request->boolean('confirm')) {
            return back()->with('status', "Not added: you already have \"{$clash->title}\" that day.");
        }

        $user->calendarOpportunities()->syncWithoutDetaching([$opportunity->id]);

        return back()->with('status', 'Added to your calendar.');
    }

    // DELETE /opportunities/{opportunity}/calendar: remove the row from the pivot table
    public function destroy(Request $request, Opportunity $opportunity)
    {
        $request->user()->calendarOpportunities()->detach($opportunity->id);

        return back()->with('status', 'Removed from your calendar.');
    }
}
