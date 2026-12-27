<?php

use App\Models\Opportunity;
use App\Models\Source;
use Database\Seeders\SourceSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

// The real websites are never called here. Http::fake() answers with small copies of their HTML structure.

beforeEach(function () {
    Sleep::fake();
    Http::preventStrayRequests();
    $this->travelTo('2026-12-28 12:00:00'); // Monday 28 Dec 2026, Malaysia time
    $this->seed(SourceSeeder::class);
});

function kecharaActivity(string $itinerary): string
{
    return '<html><head><meta name="description" content="Give out meals.">
        <meta property="og:image" content="https://www.kecharasoupkitchen.com/photo.jpg"></head><body>
        <h1><span>Food Packing</span><span> in Klang Valley</span></h1>
        <li>Open to individuals aged 18 and over.</li>
        <h2 id="itinerary">Itinerary</h2>'.$itinerary.'<h2 id="gathering-point">Gathering Point</h2>
        <iframe src="https://www.google.com/maps/embed?pb=!1m1!2d101.7131!3d3.1450!2m3!1s0x31cc%3A0xccd7!2sKechara%20Soup%20Kitchen%20Imbi!5e0!3m2!1sen"></iframe>
        <a href="https://forms.gle/abc">Sign up</a></body></html>';
}

function fakeKechara(array $activities): void
{
    $links = collect($activities)->keys()->map(fn ($slug) => "<a href=\"/volunteer/klang-valley/{$slug}\">x</a>")->join('');

    Http::fake([
        'www.kecharasoupkitchen.com/volunteer/' => Http::response('<a href="/volunteer/klang-valley">KV</a><a href="/volunteer/">Up</a>'),
        'www.kecharasoupkitchen.com/volunteer/klang-valley/' => Http::response($links),
        ...collect($activities)->mapWithKeys(fn ($html, $slug) => [
            "www.kecharasoupkitchen.com/volunteer/klang-valley/{$slug}/" => is_int($html) ? Http::response('', $html) : Http::response($html),
        ])->all(),
    ]);
}

function fakeSpca(string $events): void
{
    Http::fake(['spca-penang.net/*' => Http::response("<div class=\"em-events-list\">{$events}</div>")]);
}

const SPCA_EVENT = '<h3>Jan 2027</h3><a href="https://spca-penang.net/events/briefing-1/">Briefing for New Volunteers .</a> – 23/01/2027 at 9:30 am - 11:30 am<br />';

test('kechara: weekly days become the next date, with place, age and form', function () {
    fakeKechara(['food-packing' => kecharaActivity(
        '<p><strong>Monday to Friday</strong></p><ul><li>2:00 PM: Gather.</li><li>5:00 PM: Ends.</li></ul>
         <p><strong>Saturday</strong></p><ul><li>11:00 AM: Gather.</li></ul>'
    )]);

    $this->artisan('scrape:run', ['name' => 'Kechara'])->assertSuccessful();

    $listings = Opportunity::orderBy('start_at')->get();
    expect($listings->pluck('start_at')->map->toDateTimeString()->all())->toBe([
        '2026-12-28 14:00:00', // Monday, later today
        '2026-12-29 14:00:00',
        '2026-12-30 14:00:00',
        '2026-12-31 14:00:00',
        '2027-01-01 14:00:00', // Friday
        '2027-01-02 11:00:00', // Saturday has its own time
    ])
        ->and($listings[0]->only('title', 'organiser', 'location_text', 'lat', 'lng', 'category', 'min_age', 'registration_url', 'status', 'image_url'))->toBe([
            'title' => 'Food Packing in Klang Valley',
            'organiser' => 'Kechara Soup Kitchen',
            'location_text' => 'Kechara Soup Kitchen Imbi, Kuala Lumpur',
            'lat' => 3.145,
            'lng' => 101.7131,
            'category' => 'hunger',
            'min_age' => 18,
            'registration_url' => 'https://forms.gle/abc',
            'status' => 'pending',
            'image_url' => 'https://www.kecharasoupkitchen.com/photo.jpg',
        ]);
});

test('kechara: reads every way the days are written', function (string $label, array $days) {
    fakeKechara(['food-packing' => kecharaActivity("<p>{$label}</p><ul><li>2:00 PM: Gather.</li></ul>")]);

    $this->artisan('scrape:run', ['name' => 'Kechara'])->assertSuccessful();

    expect(Opportunity::orderBy('start_at')->get()->map(fn ($o) => $o->start_at->format('D'))->all())->toBe($days);
})->with([
    ['For Monday to Friday (Imbi)', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri']],
    ['Monday to Saturday', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']],
    ['Wednesday and Friday (Pudu)', ['Wed', 'Fri']],
    ['Wednesday &amp; Thursday', ['Wed', 'Thu']],
    ['Saturday', ['Sat']],
]);

test('kechara: a broken page is logged and the other pages are still saved', function () {
    fakeKechara([
        'medic' => 404,
        'no-day' => kecharaActivity('<p>To be confirmed</p>'),
        'food-packing' => kecharaActivity('<p>Saturday only</p><ul><li>3:00 PM: Gather.</li></ul>'),
    ]);

    $this->artisan('scrape:run', ['name' => 'Kechara'])->assertSuccessful();

    $log = Source::firstWhere('name', 'Kechara Soup Kitchen')->scrapeLogs()->sole();
    expect(Opportunity::count())->toBe(1)
        ->and($log->successes)->toBe(1)
        ->and($log->failures)->toBe(2)
        ->and($log->errors)->toContain('/medic/')->toContain('no day and time');
});

test('free tree: reads each session in the list and ignores other lists', function () {
    $page = fn ($sessions) => Http::response('<div role="listitem">About</div>'.$sessions.'<a href="https://www.freetreesociety.org/x-volunteer-booking">Book</a>');
    Http::fake([
        '*/bangsar-nursery' => $page('<div role="listitem"><h3>01</h3><p>Tuesday</p><p>9:30am till 12:00pm (2.5 Hours)</p></div>'),
        '*/taman-tugu' => $page('<div role="listitem"><h3>01</h3><p>Wednesday</p><p>8:00am till 10:00am (2 :Hours)</p></div>
            <div role="listitem"><h3>02</h3><p>Wednesday</p><p>10:30am till 12:30pm (2 Hours)</p></div>'),
    ]);

    $this->artisan('scrape:run', ['name' => 'Free Tree'])->assertSuccessful();

    expect(Opportunity::orderBy('start_at')->pluck('start_at')->map->toDateTimeString()->all())
        ->toBe(['2026-12-29 09:30:00', '2026-12-30 08:00:00', '2026-12-30 10:30:00'])
        ->and(Opportunity::first()->registration_url)->toBe('https://www.freetreesociety.org/x-volunteer-booking');
});

test('spca penang: keeps upcoming volunteer events only', function () {
    fakeSpca(SPCA_EVENT
        .'<a href="https://spca-penang.net/events/old/">Briefing for New Volunteers .</a> – 19/12/2026 at 9:30 am - 11:30 am<br />'
        .'<a href="https://spca-penang.net/events/dinner/">Charity Dinner</a> – 05/02/2027 at 7:30 pm - 10:30 pm<br />');

    $this->artisan('scrape:run', ['name' => 'SPCA'])->assertSuccessful();

    $listing = Opportunity::sole();
    expect($listing->title)->toBe('Briefing for New Volunteers')
        ->and($listing->start_at->toDateTimeString())->toBe('2027-01-23 09:30:00')
        ->and($listing->category)->toBe('animals')
        ->and($listing->source_url)->toBe('https://spca-penang.net/events/briefing-1/');
});

test('running twice saves nothing twice and keeps the admin decision', function () {
    fakeSpca(SPCA_EVENT);

    $this->artisan('scrape:run', ['name' => 'SPCA']);
    Opportunity::sole()->update(['status' => 'rejected']);
    $this->artisan('scrape:run', ['name' => 'SPCA']);

    expect(Opportunity::sole()->status)->toBe('rejected')
        ->and(Source::firstWhere('name', 'SPCA Penang')->scrapeLogs()->pluck('successes')->all())->toBe([1, 0]);
});

test('a website that is down is logged and the next source still runs', function () {
    Http::fake([
        'www.kecharasoupkitchen.com/*' => Http::response('', 500),
        'www.freetreesociety.org/*' => Http::response('', 500),
        'spca-penang.net/*' => Http::response('<div class="em-events-list">'.SPCA_EVENT.'</div>'),
    ]);

    $this->artisan('scrape:run')->assertSuccessful();

    $kechara = Source::firstWhere('name', 'Kechara Soup Kitchen');
    expect(Opportunity::count())->toBe(1)
        ->and($kechara->scrapeLogs()->sole()->failures)->toBe(1)
        ->and($kechara->last_scraped_at)->toBeNull();
});

test('sources that are off are skipped, and a site without a scraper is logged', function () {
    Source::query()->update(['active' => false]);
    $other = Source::factory()->create(['base_url' => 'https://example.org', 'active' => true]);

    $this->artisan('scrape:run')->assertSuccessful();

    Http::assertNothingSent();
    expect($other->scrapeLogs()->sole()->errors)->toContain('No scraper written');
});
