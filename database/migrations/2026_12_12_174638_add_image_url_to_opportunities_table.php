<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Listing's own photo (admin pastes it, or the scraper reads og:image later).
    // Nullable: most listings have none, then the card uses the cause photo instead.
    public function up(): void
    {
        Schema::table('opportunities', function (Blueprint $table) {
            $table->string('image_url', 500)->nullable()->after('registration_url');
        });
    }

    public function down(): void
    {
        Schema::table('opportunities', function (Blueprint $table) {
            $table->dropColumn('image_url');
        });
    }
};
