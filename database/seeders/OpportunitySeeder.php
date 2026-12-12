<?php

namespace Database\Seeders;

use App\Models\Opportunity;
use App\Models\Source;
use Illuminate\Database\Seeder;

class OpportunitySeeder extends Seeder
{
    public function run(): void
    {
        // Only use sources that are active; recycle() reuses them instead of making new ones.
        $sources = Source::where('active', true)->get();

        Opportunity::factory()->count(18)->approved()->recycle($sources)->create();
        Opportunity::factory()->count(5)->recycle($sources)->create(); // pending
        Opportunity::factory()->count(2)->rejected()->recycle($sources)->create();
    }
}
