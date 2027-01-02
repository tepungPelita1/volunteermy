<?php

namespace Database\Factories;

use App\Models\Opportunity;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Makes realistic dummy listings with real Malaysian coordinates,
 * so the Haversine radius filter (Phase 5) has something to work on.
 *
 * @extends Factory<Opportunity>
 */
class OpportunityFactory extends Factory
{
    // [place name, lat, lng]. Most are in the Klang Valley, a few further away.
    private const PLACES = [
        ['Shah Alam, Selangor', 3.0733, 101.5185],
        ['Petaling Jaya, Selangor', 3.1073, 101.6067],
        ['Subang Jaya, Selangor', 3.0565, 101.5851],
        ['Klang, Selangor', 3.0449, 101.4456],
        ['Puchong, Selangor', 3.0250, 101.6170],
        ['Kajang, Selangor', 2.9935, 101.7871],
        ['Ampang, Selangor', 3.1500, 101.7600],
        ['Gombak, Selangor', 3.2530, 101.6510],
        ['Chow Kit, Kuala Lumpur', 3.1640, 101.6980],
        ['Bangsar, Kuala Lumpur', 3.1290, 101.6790],
        ['Cheras, Kuala Lumpur', 3.0870, 101.7440],
        ['Putrajaya', 2.9264, 101.6964],
        ['Seremban, Negeri Sembilan', 2.7297, 101.9381],
        ['Ipoh, Perak', 4.5975, 101.0901],
        ['George Town, Penang', 5.4141, 100.3288],
        ['Johor Bahru, Johor', 1.4927, 103.7414],
    ];

    // category slug => possible titles
    private const TITLES = [
        'community' => ['Community Gotong-Royong', 'Ramadan Food Pack Assembly'],
        'education' => ['Weekend English Tutor', 'Refugee School Maths Helper'],
        'children-youth' => ['Youth Camp Facilitator', 'Orphanage Fun Day Helper'],
        'elderly' => ['Old Folks Home Visit', 'Senior Citizens Tech Class'],
        'hunger' => ['Soup Kitchen Server', 'Food Bank Sorting Volunteer'],
        'health' => ['Blood Donation Drive Helper', 'Free Health Screening Usher'],
        'disaster' => ['Flood Relief Packing', 'Disaster Kit Preparation'],
        'environment' => ['Beach Clean-Up', 'Mangrove Tree Planting'],
        'animals' => ['Animal Shelter Dog Walker', 'Stray Cat Feeding Round'],
        'disability-inclusion' => ['Sign Language Event Helper', 'OKU Sports Day Marshal'],
    ];

    private const ORGANISERS = [
        'Kechara Soup Kitchen', 'MAD Movement', 'Yayasan Kebajikan Komuniti',
        'Green Earth Malaysia', 'SPCA Selangor', 'Rumah Seri Kenangan',
        'Persatuan Belia Harapan', 'Malaysian Relief Network',
    ];

    public function definition(): array
    {
        $category = fake()->randomElement(array_keys(self::TITLES));
        $title = fake()->randomElement(self::TITLES[$category]);
        [$place, $lat, $lng] = fake()->randomElement(self::PLACES);
        $organiser = fake()->randomElement(self::ORGANISERS);
        $startAt = now()->addDays(fake()->numberBetween(1, 60))
            ->setTime(fake()->randomElement([8, 9, 10, 14]), 0);

        return [
            'source_id' => Source::factory(),
            'title' => $title,
            'organiser' => $organiser,
            'description' => "Join {$organiser} in {$place}. No experience needed; briefing on the day.",
            'start_at' => $startAt,
            'location_text' => $place,
            'lat' => $lat,
            'lng' => $lng,
            'category' => $category,
            'min_age' => fake()->numberBetween(0, 80),
            'registration_url' => 'https://example.org/register/'.Str::slug($title).'-'.fake()->numberBetween(100, 999),
            'source_url' => 'https://example.org/listing/'.fake()->unique()->numberBetween(1000, 99999),
            'status' => 'pending',
            // Closure runs after source_id is resolved, so the hash uses the real id.
            'hash' => fn (array $a) => Opportunity::makeHash($a['source_id'], $a['title'], (string) $a['start_at'], $a['organiser']),
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => 'approved']);
    }

    public function rejected(): static
    {
        return $this->state(['status' => 'rejected']);
    }
}
