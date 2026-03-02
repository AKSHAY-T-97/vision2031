<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvitationMailable extends Mailable
{
    use Queueable, SerializesModels;

    public array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function build(): self
    {
        $subject = $this->data['subject'] ?? 'Invitation';

        return $this->subject($subject)
            ->text('emails.invitation_keys_email')
            ->with($this->data);
    }
}
