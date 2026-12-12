<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use App\Models\ScrapeLog;
use App\Models\User;

class ScrapeLogController extends Controller
{
    // GET /admin/scrape-logs: statistics cards on top, scraper runs below
    public function index()
    {
        // Listings per status, e.g. ['approved' => 18, 'pending' => 5, 'rejected' => 2]
        $statusCounts = Opportunity::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'Listings' => $statusCounts->sum(),
            'Approved' => $statusCounts['approved'] ?? 0,
            'Pending review' => $statusCounts['pending'] ?? 0,
            'Volunteers' => User::where('role', 'volunteer')->count(),
            'Scraped OK' => ScrapeLog::sum('successes'),
            'Scrape failures' => ScrapeLog::sum('failures'),
        ];

        // with('source') loads every log's source in one extra query (eager loading)
        $logs = ScrapeLog::with('source')->latest('started_at')->paginate(20);

        return view('admin.scrape-logs.index', compact('stats', 'logs'));
    }
}
