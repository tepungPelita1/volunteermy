<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use App\Models\Source;
use App\Notifications\ListingReviewed;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpportunityController extends Controller
{
    // GET /admin: list listings of one status, with search, source and category filters.
    public function index(Request $request)
    {
        // Tab from the URL (?status=approved). Anything unknown falls back to pending.
        $status = in_array($request->query('status'), Opportunity::STATUSES)
            ? $request->query('status')
            : 'pending';

        $opportunities = Opportunity::with(['source', 'organisation'])
            ->where('status', $status)
            // when(): the filter is only added if the admin filled it in
            ->when($request->query('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('organiser', 'like', "%{$search}%");
                });
            })
            // ?source=3 = one scraped site, ?source=organisations = posted by organisations
            ->when($request->query('source'), fn ($query, $source) => $source === 'organisations'
                ? $query->whereNotNull('organisation_id')
                : $query->where('source_id', $source))
            ->when($request->query('category'), fn ($query, $category) => $query->where('category', $category))
            ->orderBy('start_at')
            ->paginate(15)
            ->withQueryString(); // keep filters in the page 2, 3... links

        // Numbers on the tabs: one GROUP BY query, e.g. ['pending' => 5, 'approved' => 18]
        $counts = Opportunity::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.opportunities.index', [
            'opportunities' => $opportunities,
            'status' => $status,
            'counts' => $counts,
            'sources' => Source::orderBy('name')->get(),
            'categories' => config('categories'),
        ]);
    }

    // GET /admin/opportunities/{opportunity}/edit: form to fix scraped data.
    // {opportunity} in the URL is turned into the model automatically (route model binding).
    public function edit(Opportunity $opportunity)
    {
        return view('admin.opportunities.edit', [
            'opportunity' => $opportunity,
            'categories' => config('categories'),
        ]);
    }

    // PUT /admin/opportunities/{opportunity}: validate and save the edits.
    public function update(Request $request, Opportunity $opportunity)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'organiser' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_at' => ['required', 'date'],
            'location_text' => ['required', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'category' => ['required', Rule::in(array_keys(config('categories')))],
            'min_age' => ['nullable', 'integer', 'between:0,100'],
            'registration_url' => ['required', 'url', 'max:255'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        $opportunity->update($data);

        return redirect()
            ->route('admin.dashboard', ['status' => $opportunity->status])
            ->with('status', "Saved \"{$opportunity->title}\".");
    }

    // PATCH /admin/opportunities/{opportunity}/status: approve or reject in one click.
    public function updateStatus(Request $request, Opportunity $opportunity)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            // An organisation needs to know why, so it can fix the listing. Scraped listings have nobody to tell.
            'rejection_reason' => [
                'nullable', 'string', 'max:500',
                Rule::requiredIf($opportunity->organisation_id && $request->input('status') === 'rejected'),
            ],
        ]);

        $opportunity->update([
            'status' => $data['status'],
            'rejection_reason' => $data['status'] === 'rejected' ? ($data['rejection_reason'] ?? null) : null,
        ]);

        // Tell the organisation (bell + email), only when the decision is new
        if ($opportunity->wasChanged('status')) {
            $opportunity->organisation?->user->notify(new ListingReviewed($opportunity));
        }

        // back() keeps the admin on the same tab, page and filters.
        return back()->with('status', "\"{$opportunity->title}\" {$data['status']}.");
    }

    // DELETE /admin/opportunities/{opportunity}: remove the row for good.
    // Only rejected listings can be deleted: pending/approved must be rejected first.
    // Rows in saved_opportunities go too (cascadeOnDelete on the foreign key).
    public function destroy(Opportunity $opportunity)
    {
        if ($opportunity->status !== 'rejected') {
            return back()->with('status', 'Reject the listing first, then delete it.');
        }

        $title = $opportunity->title;

        $opportunity->delete();

        return back()->with('status', "Deleted \"{$title}\".");
    }
}
