<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'category_id',
        'registration_type',
        'approval_status',
        'approved_at',
        'approved_by',
        'created_by',
        'user_id',
        'attending_type',
        'invited_name',
        'invited_mobile',
        'invited_email',
        'registration_code',
        'participation_type',
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'full_name',
        'email',
        'mobile',
        'whatsapp_number',
        'accomp_no',
        'is_priority',
        'organization',
        'organization_type',
        'designation',
        'city',
        'state',
        'pincode',
        'gate_id',
        'gate_session_id',
        'qr_payload',
        'checked_in_at',
        'prints_count',
        'print_status',
        'last_printed_at',
        'printed_by_id',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'checked_in_at' => 'datetime',
        'approved_at' => 'datetime',
        'last_printed_at' => 'datetime',
        'prints_count' => 'integer',
        'accomp_no' => 'integer',
        'is_priority' => 'boolean',
    ];

    public function invitation()
    {
        return $this->belongsTo(Invitation::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function printedBy()
    {
        return $this->belongsTo(User::class, 'printed_by_id');
    }

    public function verifications()
    {
        return $this->hasMany(QrVerification::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function speakerDetail()
    {
        return $this->hasOne(SpeakerDetail::class);
    }

    public function idCard()
    {
        return $this->hasOne(RegistrationIdCard::class);
    }

    public function whatsappLogs()
    {
        return $this->hasMany(RegistrationWhatsAppLog::class);
    }

    public function latestWhatsappLog()
    {
        return $this->hasOne(RegistrationWhatsAppLog::class)->latestOfMany('sent_at');
    }

    public function invitationWhatsappLogs()
    {
        return $this->hasMany(RegistrationInvitationWhatsAppLog::class);
    }

    public function latestInvitationWhatsappLog()
    {
        return $this->hasOne(RegistrationInvitationWhatsAppLog::class)->latestOfMany('sent_at');
    }

    public function gate()
    {
        return $this->belongsTo(Gate::class);
    }

    public function gateSession()
    {
        return $this->belongsTo(GateSession::class);
    }

    public function gateScans()
    {
        return $this->hasMany(GateScan::class);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (!$term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('full_name', 'like', "%{$term}%")
                ->orWhere('mobile', 'like', "%{$term}%")
                ->orWhere('whatsapp_number', 'like', "%{$term}%")
                ->orWhere('registration_code', 'like', "%{$term}%");
        });
    }
}
