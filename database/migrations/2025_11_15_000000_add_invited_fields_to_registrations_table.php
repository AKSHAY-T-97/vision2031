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
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('attending_type')->default('self')->after('user_id');
            $table->string('invited_name')->nullable()->after('attending_type');
            $table->string('invited_mobile', 20)->nullable()->after('invited_name');
            $table->string('invited_email')->nullable()->after('invited_mobile');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['attending_type', 'invited_name', 'invited_mobile', 'invited_email']);
        });
    }
};
