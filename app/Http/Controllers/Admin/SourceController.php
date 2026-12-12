<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Source;

class SourceController extends Controller
{
    // GET /admin/sources: the sites the scraper reads from (read-only for now)
    public function index()
    {
        // withCount adds an "opportunities_count" column (one COUNT subquery, no N+1)
        $sources = Source::withCount('opportunities')
            ->orderByDesc('active')
            ->orderBy('name')
            ->get();

        return view('admin.sources.index', compact('sources'));
    }
}
