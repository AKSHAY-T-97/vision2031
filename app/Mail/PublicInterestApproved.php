<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PublicInterestApproved extends Mailable
{
    use Queueable, SerializesModels;

    public Registration $registration;
    public string $password;

    public function __construct(Registration $registration, string $password)
    {
        $this->registration = $registration;
        $this->password = $password;
    }

    public function build(): self
    {
        $subject = 'Confirmation of EOI and Registration – Kerala AI FUTURECON | Kerala Regional AI Impact Conference 2026';

        return $this->subject($subject)
            ->text('emails.public_interest_approved')
            ->with([
                'password' => $this->password,
            ]);
    }
}
