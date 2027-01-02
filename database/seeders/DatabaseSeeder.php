<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Admin',  
            'email' => 'admin@volunteermy.test',
            'role' => 'admin',
    ]);

        User::factory()->create([
            'name' => 'Volunteer Test',
            'email' => 'volunteer@volunteermy.test',
            'role' => 'volunteer',
        ]);

        // Phase 2: order matters (sources before opportunities, users before preferences).
        $this->call([
            SourceSeeder::class,
            OpportunitySeeder::class,
            VolunteerPreferenceSeeder::class,
            OrganisationSeeder::class,
        ]);
    }
}
