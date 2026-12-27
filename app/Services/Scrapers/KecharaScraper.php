<?php

namespace App\Services\Scrapers;

use Illuminate\Support\Str;
use Symfony\Component\DomCrawler\Crawler;
use Throwable;

// https://www.kecharasoupkitchen.com/volunteer/
// Three levels: volunteer page -> 5 hubs -> one page per activity.
class KecharaScraper extends Scraper
{
    // Hub in the URL -> end of location_text (the landing page reads the state after the last comma)
    private const HUBS = [
        'klang-valley' => 'Kuala Lumpur',
        'johor' => 'Johor Bahru, Johor',
        'melaka' => 'Melaka',
        'penang' => 'George Town, Penang',
        'perak' => 'Ipoh, Perak',
    ];

    public function scrape(string $url): array
    {
        $listings = [];

        foreach ($this->links($this->fetch($url), '#/volunteer/[a-z-]+/?$#') as $hubUrl) {
            try {
                $activityUrls = $this->links($this->fetch($hubUrl), '#/volunteer/[a-z-]+/[a-z-]+/?$#');
            } catch (Throwable $e) {
                $this->errors[] = "{$hubUrl}: {$e->getMessage()}";

                continue;
            }

            foreach ($activityUrls as $activityUrl) {
                // One broken page must not stop the others
                try {
                    array_push($listings, ...$this->readActivity($this->fetch($activityUrl), $activityUrl));
                } catch (Throwable $e) {
                    $this->errors[] = "{$activityUrl}: {$e->getMessage()}";
                }
            }
        }

        return $listings;
    }

    // Full URLs of the links on a page that match a pattern, without repeats.
    private function links(Crawler $page, string $pattern): array
    {
        $urls = $page->filter('a[href*="/volunteer/"]')->each(fn (Crawler $a) => $a->link()->getUri());

        return collect($urls)->filter(fn ($url) => preg_match($pattern, $url))
            ->map(fn ($url) => rtrim($url, '/').'/')
            ->unique()->values()->all();
    }

    private function readActivity(Crawler $page, string $url): array
    {
        $title = $page->filter('h1')->text();           // "Food Packing in Klang Valley"
        $summary = $page->filter('meta[name="description"]')->attr('content');
        $map = $page->filter('iframe[src*="google.com/maps/embed"]')->attr('src');
        $hub = explode('/', trim(parse_url($url, PHP_URL_PATH), '/'))[1];

        // The embedded map holds the place: !2d = longitude, !3d = latitude, !2s = name
        if (! preg_match('/!2d([\d.]+)!3d([\d.]+)/', $map, $point) || ! preg_match('/!2s([^!]+)!5e/', $map, $place)) {
            throw new \RuntimeException('no location in the map');
        }

        // "aged 18 and over" / "Minimum age of 18"
        preg_match('/(?:aged|age of) (\d{1,2})/i', $page->filter('body')->text(), $age);

        $sessions = $this->readSessions($page);

        if (! $sessions) {
            throw new \RuntimeException('no day and time in the itinerary');
        }

        return array_map(fn (array $session) => [
            'title' => $title,
            'organiser' => 'Kechara Soup Kitchen',
            'description' => "{$summary}\n\nWeekly schedule: {$session['label']}, gather at {$session['time']}.",
            'start_at' => $this->nextSession($session['day'], $session['time']),
            'location_text' => urldecode($place[1]).', '.(self::HUBS[$hub] ?? Str::headline($hub)),
            'lat' => (float) $point[2],
            'lng' => (float) $point[1],
            'category' => str_contains($url, '/medic') ? 'health' : 'hunger',
            'min_age' => isset($age[1]) ? (int) $age[1] : null,
            'registration_url' => $page->filter('a[href*="forms.gle"]')->attr('href'),
            'source_url' => $url,
            'image_url' => $page->filter('meta[property="og:image"]')->attr('content', ''),
        ], $sessions);
    }

    // Itinerary = a paragraph with the day(s), then a list of times. The first time is when volunteers gather.
    // "Monday to Friday" gives one session per day, so volunteers free on any of those days can match.
    private function readSessions(Crawler $page): array
    {
        $sessions = [];
        $label = null;

        foreach ($page->filter('#itinerary')->nextAll() as $node) {
            if ($node->nodeName === 'h2') {
                break; // next section
            }

            $text = trim($node->textContent);

            if ($node->nodeName === 'p' && preg_match('/'.self::DAYS.'/', $text)) {
                $label = Str::before($text, ' - '); // drop the note after the day
            } elseif ($label && preg_match('/\d{1,2}:\d{2}\s*[AP]M/i', $text, $time)) {
                foreach ($this->daysIn($label) as $day) {
                    $sessions[] = ['label' => $label, 'day' => $day, 'time' => $time[0]];
                }
                $label = null;
            }
        }

        return $sessions;
    }

    // "Monday to Friday" -> all five days, "Wednesday & Thursday" -> those two, "Saturday" -> itself.
    private function daysIn(string $label): array
    {
        $week = explode('|', self::DAYS);

        if (preg_match('/('.self::DAYS.')\s*(?:to|-|–)\s*('.self::DAYS.')/u', $label, $range)) {
            $first = array_search($range[1], $week);
            $length = (array_search($range[2], $week) - $first + 7) % 7 + 1; // % 7: "Saturday to Monday" wraps around

            return array_map(fn ($i) => $week[($first + $i) % 7], range(0, $length - 1));
        }

        preg_match_all('/'.self::DAYS.'/', $label, $days);

        return array_values(array_unique($days[0]));
    }
}
