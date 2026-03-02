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
            $table->string('participation_type', 50)->nullable()->after('attending_type');
            $table->string('first_name')->nullable()->after('invited_email');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('gender', 20)->nullable()->after('last_name');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->string('state')->nullable()->after('city');
            $table->string('pincode', 20)->nullable()->after('state');
            $table->string('organization_type', 50)->nullable()->after('organization');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn([
                'participation_type',
                'first_name',
                'last_name',
                'gender',
                'date_of_birth',
                'state',
                'pincode',
                'organization_type',
            ]);
        });
    }
};
