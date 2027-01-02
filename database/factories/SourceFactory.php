<?php

namespace Database\Factories;

use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'base_url' => fake()->url(),
            'selector_config' => ['list' => '.listing', 'title' => 'h2'],
            'active' => true,
            'last_scraped_at' => null,
        ];
    }
}
