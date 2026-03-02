<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PanelRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sort_order',
    ];
}
