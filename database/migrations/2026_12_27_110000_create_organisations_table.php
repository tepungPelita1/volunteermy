<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // One organisation per account (users.role = 'organisation').
    // Flow: registers as pending, admin checks the certificate, then approved or rejected.
    public function up(): void
    {
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('registration_type');               // ros or ssm
            $table->string('registration_no')->unique();       // one registration number = one account
            $table->string('certificate_path');                // private file, only the admin can open it
            $table->string('phone');
            $table->string('website')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('pending');      // pending, approved, rejected
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisations');
    }
};
