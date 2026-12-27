<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// CRUD for an approved organisation's own listings.
// Every new or edited listing is pending until the admin approves it.
class OpportunityController extends Controller
{
    // GET /org/opportunities
    public function index(Request $request)
    {
        return view('org.opportunities.index', [
            'opportunities' => $request->user()->organisation->opportunities()->latest()->paginate(15),
        ]);
    }

    // GET /org/opportunities/create
    public function create()
    {
        return $this->form(new Opportunity);
    }

    // POST /org/opportunities
    public function store(Request $request)
    {
        $request->user()->organisation->opportunities()->create($this->validated($request));

        return redirect()->route('org.opportunities.index')->with('status', 'Sent for review.');
    }

    // GET /org/opportunities/{opportunity}/edit
    public function edit(Request $request, Opportunity $opportunity)
    {
        $this->mustOwn($request, $opportunity);

        return $this->form($opportunity);
    }

    // PUT /org/opportunities/{opportunity}
    public function update(Request $request, Opportunity $opportunity)
    {
        $this->mustOwn($request, $opportunity);
        $opportunity->update($this->validated($request, $opportunity));

        return redirect()->route('org.opportunities.index')->with('status', 'Saved and sent for review.');
    }

    // DELETE /org/opportunities/{opportunity}
    public function destroy(Request $request, Opportunity $opportunity)
    {
        $this->mustOwn($request, $opportunity);
        $opportunity->delete();

        return redirect()->route('org.opportunities.index')->with('status', "Deleted \"{$opportunity->title}\".");
    }

    // Organisation A must not touch organisation B's listings (or scraped ones)
    private function mustOwn(Request $request, Opportunity $opportunity): void
    {
        abort_unless($opportunity->organisation_id === $request->user()->organisation->id, 403);
    }

    private function form(Opportunity $opportunity)
    {
        // Split "Dewan MBSA, Shah Alam, Selangor" back into place + town for the edit form
        $town = null;
        $place = $opportunity->location_text;
        foreach (config('locations') as $name => $location) {
            $ending = ', '.$this->townAndState($name);
            if ($place && str_ends_with($place, $ending)) {
                [$place, $town] = [substr($place, 0, -strlen($ending)), $name];
                break;
            }
        }

        return view('org.opportunities.form', [
            'opportunity' => $opportunity,
            'place' => $place,
            'town' => $town,
            'towns' => config('locations'),
            'categories' => config('categories'),
        ]);
    }

    // "Shah Alam, Selangor", or just "Kuala Lumpur" when town and state are the same.
    // The state goes last because the landing page's state filter reads the text after the last comma.
    private function townAndState(string $town): string
    {
        return implode(', ', array_unique([$town, config('locations')[$town]['state']]));
    }

    // Validation shared by store and update; returns the columns to save
    private function validated(Request $request, ?Opportunity $opportunity = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            // Times are Malaysia time
            'start_at' => ['required', 'date', 'after:'.now('Asia/Kuala_Lumpur')->toDateTimeString()],
            'category' => ['required', Rule::in(array_keys(config('categories')))],
            'min_age' => ['nullable', 'integer', 'between:0,100'],
            'place' => ['required', 'string', 'max:150'],
            'town' => ['required', Rule::in(array_keys(config('locations')))],
            // The pin on the map. Must be in Malaysia; without a pin the town centre is used
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:0.8,7.6'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:99.5,119.5'],
            'registration_url' => ['required', 'url:http,https', 'max:255'],
        ], ['start_at.after' => 'Pick a date and time that has not passed.']);

        $organisation = $request->user()->organisation;
        $startAt = Carbon::parse($data['start_at'])->toDateTimeString();
        $hash = Opportunity::makeHash("org-{$organisation->id}", $data['title'], $startAt, $organisation->name);

        if (Opportunity::where('hash', $hash)->whereKeyNot($opportunity?->id)->exists()) {
            throw ValidationException::withMessages(['title' => 'You already have a listing with this title and time.']);
        }

        $location = config('locations')[$data['town']];

        return [
            'title' => $data['title'],
            'organiser' => $organisation->name,          // taken from the account, so nobody can use another name
            'description' => $data['description'],
            'start_at' => $startAt,
            'category' => $data['category'],
            'min_age' => $data['min_age'] ?? null,
            'location_text' => $data['place'].', '.$this->townAndState($data['town']),
            'lat' => $data['lat'] ?? $location['lat'],   // the pin, else the town centre; used by the radius search
            'lng' => $data['lng'] ?? $location['lng'],
            'registration_url' => $data['registration_url'],
            'hash' => $hash,
            'status' => 'pending',                       // new and edited listings are both reviewed
            'rejection_reason' => null,
        ];
    }
}
