<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Human-readable place name shown on the dashboard, e.g. "Shah Alam".
        Schema::table('volunteer_preferences', function (Blueprint $table) {
            $table->string('location_name')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('volunteer_preferences', function (Blueprint $table) {
            $table->dropColumn('location_name');
        });
    }
};
