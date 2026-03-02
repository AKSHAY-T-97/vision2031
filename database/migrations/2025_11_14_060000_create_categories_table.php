<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // Seed initial categories
        DB::table('categories')->insert([
            ['name' => 'India AI Mission officials and experts', 'slug' => 'india-ai-mission'],
            ['name' => 'Senior representatives from the Central and State Governments', 'slug' => 'senior-representatives-govt'],
            ['name' => 'International AI practitioners and thought leaders', 'slug' => 'international-ai-practitioners'],
            ['name' => 'Representatives from technology companies and startups', 'slug' => 'tech-companies-startups'],
            ['name' => 'Leading AI researchers and academics', 'slug' => 'researchers-academics'],
            ['name' => 'Civil society organizations and NGOs', 'slug' => 'civil-society-ngos'],
            ['name' => 'Media and press', 'slug' => 'media-press'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
