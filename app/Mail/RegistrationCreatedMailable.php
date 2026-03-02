<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RegistrationCreatedMailable extends Mailable
{
    use Queueable, SerializesModels;

    public Registration $registration;

    public function __construct(Registration $registration)
    {
        $this->registration = $registration;
    }

    public function build(): self
    {
        $subject = 'Registration Confirmation';

        $mail = $this->subject($subject)
            ->text('emails.registration_created')
            ->with([
                'registration' => $this->registration,
                'idcard_url' => $this->registration->idCard?->file_name ? url('idcard/' . $this->registration->idCard->file_name) : null,
                'gate' => $this->registration->gate?->name ?? null,
                'gate_session' => $this->registration->gateSession?->name ?? null,
            ]);

        $fileName = $this->registration->idCard?->file_name;
        if ($fileName) {
            $filePath = public_path('idcard' . DIRECTORY_SEPARATOR . $fileName);
            if (is_file($filePath)) {
                $mail->attach($filePath, [
                    'as' => $fileName,
                    'mime' => 'application/pdf',
                ]);
            }
        }

        return $mail;
    }
}
