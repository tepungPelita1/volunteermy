<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PreferenceController extends Controller
{
    // Days a volunteer can pick (value saved in DB => label on the form).
    public const DAYS = [
        'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu',
        'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun',
    ];

    // GET /preferences: show the form, filled with saved values if any.
    public function edit(Request $request)
    {
        return view('preferences.edit', [
            'preference' => $request->user()->preference, // null for a new volunteer
            'locations' => config('locations'),
            'categories' => config('categories'),
            'days' => self::DAYS,
        ]);
    }

    // PUT /preferences: validate, then create or update the one row for this user.
    public function update(Request $request)
    {
        $data = $request->validate([
            'location_name' => ['nullable', 'string', 'max:100'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['required', 'integer', 'between:5,50'],
            'max_hours' => ['nullable', 'integer', 'between:1,40'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => [Rule::in(array_keys(config('categories')))],
            'available_days' => ['required', 'array', 'min:1'],
            'available_days.*' => [Rule::in(array_keys(self::DAYS))],
        ]);

        // One preference row per user: update it if it exists, otherwise create it.
        $request->user()->preference()->updateOrCreate([], $data);

        return redirect()->route('preferences.edit')->with('status', 'Preferences saved.');
    }
}
