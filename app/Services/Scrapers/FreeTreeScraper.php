<?php

namespace App\Services\Scrapers;

use Symfony\Component\DomCrawler\Crawler;
use Throwable;

// https://www.freetreesociety.org/activities
// Two nurseries with weekly public sessions. Their pages have no map, so the location is kept here.
class FreeTreeScraper extends Scraper
{
    private const NURSERIES = [
        'bangsar-nursery' => ['name' => 'Bangsar Nursery', 'place' => 'Jalan Limau Purut, Bangsar, Kuala Lumpur', 'lat' => 3.1377, 'lng' => 101.6765, 'min_age' => 10],
        'taman-tugu' => ['name' => 'Taman Tugu Nursery', 'place' => 'Taman Tugu, Kuala Lumpur', 'lat' => 3.1534, 'lng' => 101.6844, 'min_age' => 5],
    ];

    public function scrape(string $url): array
    {
        $listings = [];

        foreach (self::NURSERIES as $path => $nursery) {
            // https://www.freetreesociety.org/activities -> https://www.freetreesociety.org/bangsar-nursery
            $pageUrl = dirname($url).'/'.$path;

            try {
                array_push($listings, ...$this->readNursery($this->fetch($pageUrl), $pageUrl, $nursery));
            } catch (Throwable $e) {
                $this->errors[] = "{$pageUrl}: {$e->getMessage()}";
            }
        }

        return $listings;
    }

    private function readNursery(Crawler $page, string $url, array $nursery): array
    {
        $booking = $page->filter('a[href*="volunteer-booking"]')->link()->getUri();
        $listings = [];

        // Each session is a list item: "01", "Wednesday", "8:00am till 10:00am (2 Hours)"
        foreach ($page->filter('[role="listitem"]') as $item) {
            if (! preg_match('/('.self::DAYS.')\s*(\d{1,2}:\d{2}\s*[ap]m) till (\d{1,2}:\d{2}\s*[ap]m)/i', $item->textContent, $match)) {
                continue; // some other list on the page
            }

            [, $day, $start, $end] = $match;

            $listings[] = [
                'title' => "Nursery Volunteer Workshop at {$nursery['name']}",
                'organiser' => 'Free Tree Society',
                'description' => "Help grow and care for free trees at the {$nursery['name']}.\n\nWeekly schedule: {$day}, {$start} to {$end}. Book first and wait for the confirmation email.",
                'start_at' => $this->nextSession($day, $start),
                'location_text' => $nursery['place'],
                'lat' => $nursery['lat'],
                'lng' => $nursery['lng'],
                'category' => 'environment',
                'min_age' => $nursery['min_age'],
                'registration_url' => $booking,
                'source_url' => $url,
            ];
        }

        if (! $listings) {
            throw new \RuntimeException('no sessions found');
        }

        return $listings;
    }
}
