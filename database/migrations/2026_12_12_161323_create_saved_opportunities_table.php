<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Pivot table for "Save" (heart): which volunteer saved which listing.
    // Many-to-many: one user saves many listings, one listing is saved by many users.
    public function up(): void
    {
        Schema::create('saved_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();                              // created_at = when it was saved
            $table->unique(['user_id', 'opportunity_id']);     // cannot save the same listing twice
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_opportunities');
    }
};
