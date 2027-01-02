<?php

namespace Database\Seeders;

use App\Models\Opportunity;
use App\Models\Source;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OpportunitySeeder extends Seeder
{
    public function run(): void
    {
        // Sample listings get their own source, so they never mix with the really scraped ones.
        // Off = scrape:run skips it. recycle() reuses this source instead of making new ones.
        $sources = Source::create([
            'name' => 'Sample listings',
            'base_url' => 'https://example.org',
            'active' => false,
        ]);

        Opportunity::factory()->count(18)->approved()->recycle($sources)->create();
        Opportunity::factory()->count(5)->recycle($sources)->create(); // pending
        Opportunity::factory()->count(2)->rejected()->recycle($sources)->create();

        // Phase 6 demo: weekend listings around Shah Alam in the seeded volunteer's causes
        // (hunger, education, community), so their Top 10 has enough cards to show.
        $demo = [
            // [title, organiser, category, place, lat, lng, weeks ahead, day]
            ['Soup Kitchen Server', 'Kechara Soup Kitchen', 'hunger', 'Klang, Selangor', 3.0449, 101.4456, 0, 'saturday'],
            ['Weekend English Tutor', 'MAD Movement', 'education', 'Shah Alam, Selangor', 3.0733, 101.5185, 0, 'sunday'],
            ['Community Gotong-Royong', 'Yayasan Kebajikan Komuniti', 'community', 'Subang Jaya, Selangor', 3.0565, 101.5851, 1, 'saturday'],
            ['Food Bank Sorting Volunteer', 'Malaysian Relief Network', 'hunger', 'Petaling Jaya, Selangor', 3.1073, 101.6067, 1, 'sunday'],
            ['Refugee School Maths Helper', 'Persatuan Belia Harapan', 'education', 'Puchong, Selangor', 3.0250, 101.6170, 2, 'saturday'],
            ['Ramadan Food Pack Assembly', 'Yayasan Kebajikan Komuniti', 'community', 'Shah Alam, Selangor', 3.0733, 101.5185, 3, 'sunday'],
            ['Food Bank Sorting Volunteer', 'Kechara Soup Kitchen', 'hunger', 'Bangsar, Kuala Lumpur', 3.1290, 101.6790, 4, 'saturday'],
        ];

        // A few demo listings get their own photo (public/images/opportunities); the rest use the cause photo.
        // Stored as a full URL (asset()) so it passes the admin form's 'url' validation if re-saved.
        $images = [
            'Weekend English Tutor' => 'outdoor-reading.jpg',
            'Community Gotong-Royong' => 'park-cleanup.jpg',
            'Ramadan Food Pack Assembly' => 'food-packing.jpg',
        ];

        foreach ($demo as [$title, $organiser, $category, $place, $lat, $lng, $weeks, $day]) {
            Opportunity::factory()->approved()->recycle($sources)->create([
                'title' => $title,
                'organiser' => $organiser,
                'category' => $category,
                'location_text' => $place,
                'lat' => $lat,
                'lng' => $lng,
                'description' => "Join {$organiser} in {$place}. No experience needed; briefing on the day.",
                // e.g. "next saturday" + N weeks, at 9am
                'start_at' => Carbon::parse("next {$day}")->addWeeks($weeks)->setTime(9, 0),
                'image_url' => isset($images[$title]) ? asset("images/opportunities/{$images[$title]}") : null,
            ]);
        }
    }
}
