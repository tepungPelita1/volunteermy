<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class VolunteerPreferenceSeeder extends Seeder
{
    public function run(): void
    {
        $volunteer = User::where('email', 'volunteer@volunteermy.test')->first();

        // Shah Alam, 25 km, likes food/education/community, free on weekends.
        $volunteer->preference()->create([
            'location_name' => 'Shah Alam',
            'lat' => 3.0733,
            'lng' => 101.5185,
            'radius_km' => 25,
            'categories' => ['hunger', 'education', 'community'],
            'available_days' => ['sat', 'sun'],
        ]);
    }
}
