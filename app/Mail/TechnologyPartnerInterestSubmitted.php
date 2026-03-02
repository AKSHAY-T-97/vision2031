<?php

namespace App\Mail;

use App\Models\TechnologyPartnerInterest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TechnologyPartnerInterestSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public TechnologyPartnerInterest $interest;

    public function __construct(TechnologyPartnerInterest $interest)
    {
        $this->interest = $interest;
    }

    public function build(): self
    {
        $subject = 'Technology Partner EoI - ' . $this->interest->organisation_name;

        return $this->subject($subject)
            ->text('emails.technology_partner_interest');
    }
}
