<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GateScan extends Model
{
    use HasFactory;

    protected $fillable = [
        'gate_id',
        'gate_session_id',
        'activity_id',
        'registration_id',
        'verifier_id',
        'qr_payload',
        'result',
        'notes',
        'scanned_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    public function gate()
    {
        return $this->belongsTo(Gate::class);
    }

    public function session()
    {
        return $this->belongsTo(GateSession::class, 'gate_session_id');
    }

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }

    public function scanner()
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }
}
