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
        Schema::create('technology_partner_interests', function (Blueprint $table) {
            $table->id();
            $table->string('organisation_name');
            $table->text('registered_address');
            $table->string('website_url')->nullable();
            $table->string('organisation_nature');
            $table->string('year_of_incorporation')->nullable();
            $table->text('organisation_profile')->nullable();
            $table->string('authorised_name');
            $table->string('authorised_designation');
            $table->string('authorised_email');
            $table->string('authorised_mobile');
            $table->json('partnership_categories')->nullable();
            $table->string('partnership_category_other')->nullable();
            $table->string('paid_partnership_option');
            $table->text('ai_solutions')->nullable();
            $table->text('additional_requirements')->nullable();
            $table->string('declaration_place')->nullable();
            $table->date('declaration_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('technology_partner_interests');
    }
};
