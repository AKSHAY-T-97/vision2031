<?php

namespace App\Events;

use App\Models\Registration;
use App\Models\QrVerification;
use App\Models\User;

class AlreadyVerifiedAttempted
{
    public Registration $registration;
    public ?QrVerification $verification;
    public ?User $attemptedBy;
    public \DateTimeImmutable $attemptedAt;

    public function __construct(Registration $registration, ?QrVerification $verification = null, ?User $attemptedBy = null)
    {
        $this->registration = $registration;
        $this->verification = $verification;
        $this->attemptedBy = $attemptedBy;
        $this->attemptedAt = new \DateTimeImmutable();
    }
}
