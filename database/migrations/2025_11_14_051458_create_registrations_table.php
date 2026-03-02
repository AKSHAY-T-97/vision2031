<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('registration_code')->unique();
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->string('mobile', 20)->unique();
            $table->string('organization')->nullable();
            $table->string('designation')->nullable();
            $table->string('city')->nullable();
            $table->string('qr_payload')->unique();
            $table->timestamp('checked_in_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
