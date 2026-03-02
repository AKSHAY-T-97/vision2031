<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GateSession extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_LIVE = 'live';
    public const STATUS_ENDED = 'ended';

    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_LIVE,
        self::STATUS_ENDED,
    ];

    protected $fillable = [
        'gate_id',
        'name',
        'start_at',
        'end_at',
        'status',
        'registration_limit',
        'entry_limit',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'registration_limit' => 'integer',
        'entry_limit' => 'integer',
    ];

    protected $attributes = [
        'status' => self::STATUS_SCHEDULED,
    ];

    public static function statusOptions(): array
    {
        return [
            self::STATUS_SCHEDULED => 'Scheduled',
            self::STATUS_LIVE => 'Live',
            self::STATUS_ENDED => 'Ended',
        ];
    }

    public function gate()
    {
        return $this->belongsTo(Gate::class);
    }

    public function scans()
    {
        return $this->hasMany(GateScan::class);
    }
}
