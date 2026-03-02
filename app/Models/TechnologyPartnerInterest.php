<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TechnologyPartnerInterest extends Model
{
    use HasFactory;

    protected $fillable = [
        'organisation_name',
        'registered_address',
        'website_url',
        'organisation_nature',
        'year_of_incorporation',
        'organisation_profile',
        'authorised_name',
        'authorised_designation',
        'authorised_email',
        'authorised_mobile',
        'partnership_categories',
        'partnership_category_other',
        'paid_partnership_option',
        'ai_solutions',
        'additional_requirements',
        'declaration_place',
        'declaration_date',
    ];

    protected $casts = [
        'partnership_categories' => 'array',
        'declaration_date' => 'date',
    ];
}
