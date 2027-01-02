<?php

namespace App\Services\Scrapers;

use Illuminate\Support\Carbon;
use Symfony\Component\DomCrawler\Crawler;

// https://spca-penang.net/upcoming-events/
// One page with real dates: <a>Briefing for New Volunteers</a> – 23/01/2027 at 9:30 am - 11:30 am<br>
class SpcaPenangScraper extends Scraper
{
    public function scrape(string $url): array
    {
        $listings = [];
        $events = $this->fetch($url)->filter('.em-events-list a[href*="/events/"]');

        if ($events->count() === 0) {
            $this->errors[] = "{$url}: no events found";
        }

        $events->each(function (Crawler $event) use ($url, &$listings) {
            $title = rtrim($event->text(), ' .');

            // The date is plain text right after the link
            $after = $event->getNode(0)->nextSibling?->textContent ?? '';

            if (! preg_match('#(\d{2}/\d{2}/\d{4}) at (\d{1,2}:\d{2} [ap]m)#i', $after, $match)) {
                $this->errors[] = "{$title}: no date";

                return;
            }

            // The calendar can also hold fundraisers; only volunteer events belong here
            if (! str_contains(strtolower($title), 'volunteer')) {
                return;
            }

            $listings[] = [
                'title' => $title,
                'organiser' => 'SPCA Penang',
                'description' => 'New volunteers must attend this briefing before they can help at the SPCA Penang shelter. Register first, because places are limited.',
                'start_at' => Carbon::createFromFormat('d/m/Y g:i a', "{$match[1]} {$match[2]}", 'Asia/Kuala_Lumpur'),
                'location_text' => 'Jalan Jeti Jelutong, George Town, Penang',
                'lat' => 5.3959,
                'lng' => 100.3169,
                'category' => 'animals',
                'min_age' => 15,
                'registration_url' => dirname($url).'/be-a-volunteer/',
                'source_url' => $event->link()->getUri(),
            ];
        });

        return $listings;
    }
}
