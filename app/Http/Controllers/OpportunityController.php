<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OpportunityController extends Controller
{
    // Sort options for the dropdown: ?sort=key => [column, direction, label]
    public const SORTS = [
        'soonest' => ['start_at', 'asc', 'Soonest first'],
        'newest' => ['created_at', 'desc', 'Newly added'],
        'title' => ['title', 'asc', 'Title A-Z'],
    ];

    // GET / (landing page): every published listing, open to guests.
    // Filters: ?q=beach, ?category=hunger, ?state=Selangor; order: ?sort=newest
    public function index(Request $request)
    {
        // Hero numbers, counted from the database
        $stats = [
            'listings' => Opportunity::published()->count(),
            'organisers' => Opportunity::published()->distinct()->count('organiser'),
            'causes' => Opportunity::published()->distinct()->count('category'),
        ];

        // Listings per cause for the cause tiles: ['hunger' => 4, 'disaster' => 6, ...]
        $causeCounts = Opportunity::published()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('welcome', $this->listing($request, 'home', 'opportunities') + [
            'stats' => $stats,
            'causeCounts' => $causeCounts,
        ]);
    }

    // GET /browse (logged in): the same list and filters, but inside the app layout with the sidebar
    public function browse(Request $request)
    {
        return view('opportunities.browse', $this->listing($request, 'browse'));
    }

    // Shared by index() and browse(): filter, sort and paginate published listings.
    // $route is where the filter form submits; $fragment makes page links jump to a section.
    private function listing(Request $request, string $route, ?string $fragment = null): array
    {
        // Unknown ?sort= values fall back to the default
        $sort = $request->query('sort', 'soonest');
        $sort = isset(self::SORTS[$sort]) ? $sort : 'soonest';
        [$sortColumn, $sortDirection] = self::SORTS[$sort];

        // States for the dropdown, taken from the end of location_text ("Shah Alam, Selangor" -> "Selangor")
        $states = Opportunity::published()
            ->pluck('location_text')
            ->map(fn ($text) => trim(Str::afterLast($text, ',')))
            ->unique()
            ->sort()
            ->values();

        $opportunities = Opportunity::published()
            // Keyword search in title or organiser. The inner where() groups the OR in brackets,
            // so it becomes: status = approved AND (title LIKE ... OR organiser LIKE ...)
            ->when($request->query('q'), fn ($q, $keyword) => $q->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$keyword}%")
                ->orWhere('organiser', 'like', "%{$keyword}%")))
            ->when($request->query('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->query('state'), fn ($q, $state) => $q->where('location_text', 'like', "%{$state}"))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(12)
            ->withQueryString();

        // Page links jump back to the list section. Only call fragment() with a value:
        // fragment() with no argument (or null) is a getter and returns the string, not the paginator.
        if ($fragment) {
            $opportunities->fragment($fragment);
        }

        return [
            'opportunities' => $opportunities,
            'states' => $states,
            'categories' => config('categories'),
            'sorts' => self::SORTS,
            'sort' => $sort,
            'formAction' => route($route).($fragment ? "#{$fragment}" : ''),
        ];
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
