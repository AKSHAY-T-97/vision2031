<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class RegistrationWhatsAppLog extends Model
{
    use HasFactory;

    protected $table = 'registration_whatsapp_logs';

    protected $fillable = [
        'registration_id',
        'phone',
        'status',
        'response',
        'sent_by',
        'sent_at',
    ];

    protected $casts = [
        'response' => 'array',
        'sent_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function sentBy()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
