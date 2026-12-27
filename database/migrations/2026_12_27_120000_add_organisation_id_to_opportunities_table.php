<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A listing now has one of two origins:
    //   scraped              -> source_id + source_url
    //   posted by its owner  -> organisation_id
    public function up(): void
    {
        Schema::table('opportunities', function (Blueprint $table) {
            $table->unsignedBigInteger('source_id')->nullable()->change();
            $table->string('source_url')->nullable()->change();
            $table->foreignId('organisation_id')->nullable()->after('source_id')->constrained()->cascadeOnDelete();
            $table->string('rejection_reason', 500)->nullable()->after('status');
        });
    }

    // source_id and source_url stay nullable: posted listings have no source, so NOT NULL would fail.
    public function down(): void
    {
        Schema::table('opportunities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organisation_id');
            $table->dropColumn('rejection_reason');
        });
    }
};
