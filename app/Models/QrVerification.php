<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QrVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_id',
        'verifier_id',
        'qr_payload',
        'result',
        'notes',
        'verified_at',
        'prints_count',
        'print_status',
        'last_printed_at',
        'printed_by_id',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'last_printed_at' => 'datetime',
        'prints_count' => 'integer',
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }

    public function printedBy()
    {
        return $this->belongsTo(User::class, 'printed_by_id');
    }
}
