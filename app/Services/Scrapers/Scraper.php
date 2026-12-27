<?php

namespace App\Services\Scrapers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Symfony\Component\DomCrawler\Crawler;

// Shared parts of every scraper. Each website gets its own class with its own CSS selectors.
abstract class Scraper
{
    protected const DAYS = 'Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday';

    // Pages or sessions that could not be read. They go to scrape_logs.errors.
    public array $errors = [];

    // Reads the website and returns a list of arrays, one per listing (keys = opportunities columns).
    abstract public function scrape(string $url): array;

    // Download one page and hand its HTML to DomCrawler.
    protected function fetch(string $url): Crawler
    {
        Sleep::for(1)->second(); // be polite: at most one request per second

        $html = Http::withUserAgent('Mozilla/5.0 (compatible; StudentProjectBot/1.0)')
            ->timeout(20)
            ->retry(2, 1000)
            ->get($url)
            ->throw()
            ->body();

        // The URL lets DomCrawler turn relative links into full ones: link()->getUri()
        $page = new Crawler(null, $url);
        $page->addHtmlContent($html, 'UTF-8');

        return $page;
    }

    // Weekly activity -> its next date, e.g. ("Saturday", "7:15 PM") -> this coming Saturday 19:15.
    // Listing times are Malaysia time, but the app clock is UTC.
    protected function nextSession(string $day, string $time): Carbon
    {
        $now = now('Asia/Kuala_Lumpur');
        $session = $now->copy()->setTimeFromTimeString($time);

        while ($session->englishDayOfWeek !== $day || $session <= $now) {
            $session->addDay();
        }

        return $session;
    }
}
