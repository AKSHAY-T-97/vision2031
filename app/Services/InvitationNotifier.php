<?php

namespace App\Services;

use App\Mail\InvitationMailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class InvitationNotifier
{
    /**
     * Send email notification (sample). You can wire Mailables here.
     */
    public function sendEmail(string $to, string $subject, array $data): bool
    {
        // Sample implementation: log and return true.
        Log::info('sendEmail called', ['to' => $to, 'subject' => $subject, 'data' => $data]);

        $data['subject'] = $data['subject'] ?? $subject;

        Mail::to($to)->send(new InvitationMailable($data));

        return true;
    }

    /**
     * Send SMS (sample function). Replace with your SMS provider API.
     */
    public function sendSms(string $mobile, string $message): bool
    {
        Log::info('sendSms called', ['mobile' => $mobile, 'message' => $message]);

        // Example pseudocode using an HTTP API (replace URL and payload):
        // $resp = Http::post('https://sms-provider.example/api/send', [
        //     'to' => $mobile,
        //     'message' => $message,
        //     'api_key' => config('services.sms.api_key'),
        // ]);

        // return $resp->successful();

        return true;
    }

    /**
     * Send WhatsApp message (sample function). Replace with actual provider code.
     */
    public function sendWhatsApp(string $mobile, string $message): bool
    {
        Log::info('sendWhatsApp called', ['mobile' => $mobile, 'message' => $message]);

        // Example pseudocode for WhatsApp API (e.g., Twilio or other provider):
        // $resp = Http::withToken(config('services.whatsapp.token'))->post('https://whatsapp-api.example/messages', [
        //     'to' => $mobile,
        //     'type' => 'text',
        //     'text' => ['body' => $message],
        // ]);

        // return $resp->successful();

        return true;
    }
}
