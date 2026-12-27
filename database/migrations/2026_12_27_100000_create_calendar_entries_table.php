<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Pivot table for "Add to calendar": which volunteer plans to attend which listing.
    // Same shape as saved_opportunities (many-to-many).
    public function up(): void
    {
        Schema::create('calendar_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'opportunity_id']);     // cannot add the same listing twice
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_entries');
    }
};
