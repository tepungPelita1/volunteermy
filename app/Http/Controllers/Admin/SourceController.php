<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Source;
use Illuminate\Http\Request;

// Full CRUD for the sites we scrape, plus On/Off.
// The admin adds only a name and a link; making sure the site can be scraped is the admin's job.
class SourceController extends Controller
{
    // GET /admin/sources
    public function index()
    {
        // withCount adds an "opportunities_count" column (one COUNT subquery, no N+1)
        $sources = Source::withCount('opportunities')
            ->orderByDesc('active')
            ->orderBy('name')
            ->get();

        return view('admin.sources.index', compact('sources'));
    }

    // GET /admin/sources/create
    public function create()
    {
        return view('admin.sources.form', ['source' => new Source(['active' => true])]);
    }

    // POST /admin/sources
    public function store(Request $request)
    {
        $source = Source::create($this->validated($request));

        return redirect()->route('admin.sources.index')->with('status', "Added \"{$source->name}\".");
    }

    // GET /admin/sources/{source}/edit
    public function edit(Source $source)
    {
        return view('admin.sources.form', ['source' => $source]);
    }

    // PUT /admin/sources/{source}
    public function update(Request $request, Source $source)
    {
        $source->update($this->validated($request));

        return redirect()->route('admin.sources.index')->with('status', "Saved \"{$source->name}\".");
    }

    // DELETE /admin/sources/{source}
    // opportunities.source_id is cascadeOnDelete, so MySQL deletes this source's listings too.
    public function destroy(Source $source)
    {
        $source->delete();

        return redirect()->route('admin.sources.index')->with('status', "Deleted \"{$source->name}\".");
    }

    // PATCH /admin/sources/{source}/toggle: On <-> Off
    public function toggle(Source $source)
    {
        $source->update(['active' => ! $source->active]);

        return back()->with('status', "\"{$source->name}\" is now ".($source->active ? 'on' : 'off').'.');
    }

    // Validation shared by store and update.
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'base_url' => ['required', 'url:http,https', 'max:255'],
        ]);

        // Unticked checkbox sends nothing, so read it with boolean()
        $data['active'] = $request->boolean('active');

        return $data;
    }
}
