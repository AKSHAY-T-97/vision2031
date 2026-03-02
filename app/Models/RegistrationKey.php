<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'participation_type',
        'source',
        'issued_to_mobile',
        'issued_to_email',
        'issued_to_name',
        'batch_code',
        'status',
        'created_by',
        'used_by_registration_id',
        'used_at',
    ];

    protected $casts = [
        'used_at' => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usedRegistration()
    {
        return $this->belongsTo(Registration::class, 'used_by_registration_id');
    }
}
