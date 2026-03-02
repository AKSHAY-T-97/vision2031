<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParticipationType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'all_session_access',
        'sort_order',
    ];

    protected $casts = [
        'all_session_access' => 'boolean',
    ];
}
