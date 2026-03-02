<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('participation_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('organization_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        DB::table('participation_types')->insert([
            ['name' => 'Delegate', 'slug' => 'delegate', 'sort_order' => 1],
            ['name' => 'Speaker', 'slug' => 'speaker', 'sort_order' => 2],
            ['name' => 'Official', 'slug' => 'official', 'sort_order' => 3],
            ['name' => 'Partner', 'slug' => 'partner', 'sort_order' => 4],
            ['name' => 'Sponsor', 'slug' => 'sponsor', 'sort_order' => 5],
        ]);

        DB::table('organization_types')->insert([
            ['name' => 'Government', 'slug' => 'government', 'sort_order' => 1],
            ['name' => 'PSU', 'slug' => 'psu', 'sort_order' => 2],
            ['name' => 'Industry', 'slug' => 'industry', 'sort_order' => 3],
            ['name' => 'Startup', 'slug' => 'startup', 'sort_order' => 4],
            ['name' => 'Academia', 'slug' => 'academia', 'sort_order' => 5],
            ['name' => 'Other', 'slug' => 'other', 'sort_order' => 6],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participation_types');
        Schema::dropIfExists('organization_types');
    }
};
