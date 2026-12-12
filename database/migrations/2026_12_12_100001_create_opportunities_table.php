<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One volunteering listing, scraped from a source and reviewed by admin.
        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('organiser');
            $table->text('description')->nullable();
            $table->dateTime('start_at');
            $table->string('location_text');
            $table->decimal('lat', 10, 7)->nullable(); // null = not geocoded yet
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('category');                // one slug from config/categories.php
            $table->string('registration_url');        // redirect to organiser's site
            $table->string('source_url');              // page it was scraped from
            $table->string('status')->default('pending'); // pending / approved / rejected
            $table->string('hash', 40)->unique();      // sha1, stops duplicate listings
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
