<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Gate extends Model
{
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'name', 'code', 'description', 'scan_from', 'scan_to', 'once_per_qr',
    ];

    protected $casts = [
        'scan_from' => 'datetime',
        'scan_to' => 'datetime',
        'once_per_qr' => 'boolean',
    ];

    public function scans()
    {
        return $this->hasMany(GateScan::class);
    }

    public function sessions()
    {
        return $this->hasMany(GateSession::class);
    }
}
