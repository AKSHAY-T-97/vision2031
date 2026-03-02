<?php

namespace App\Services;

use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WelcomeWhatsAppService
{
    public function sendWelcomeDocument(Registration $registration): array
    {
        $normalizedNumber = $this->normalizePhoneNumber($registration->mobile ?? '');
        if ($normalizedNumber === '') {
            return [
                'ok' => false,
                'message' => 'Invalid phone number for WhatsApp.',
            ];
        }

        $apiUrl = env('WHATSAPP_API_URL');
        $apiKey = env('WHATSAPP_API_KEY');
        $language = env('WHATSAPP_LANGUAGE', 'en');
        $templateName = env('WELCOME_WHATSAPP_TEMPLATE_NAME');

        if (!$apiUrl || !$apiKey || !$templateName) {
            return [
                'ok' => false,
                'message' => 'WhatsApp welcome service is not configured.',
            ];
        }

        // $document = $this->buildWelcomeDocument($registration);

        $payload = [
            'phoneNumber' => $normalizedNumber,
            'template' => [
                'name' => $templateName,
                'language' => [
                    'code' => $language,
                ],
                'components' => [
                    [
                        'type' => 'header',
                        'parameters' => [
                            [
                                'type' => 'document',
                                'document' => [
                                    'link' => 'https://keralaaifuturecon.in/Agenda_Regional_AI_Impact_Conference.pdf',
                                    'filename' => 'Agenda_Regional_AI_Impact_Conference.pdf',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        Log::info('WhatsApp welcome payload', [
            'url' => $apiUrl,
            'payload' => $payload,
        ]);

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'Content-Type' => 'application/json',
        ])->post($apiUrl, $payload);

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json(),
        ];
    }

    // protected function buildWelcomeDocument(Registration $registration): array
    // {
    //     $fileName = 'welcome-' . ($registration->registration_code ?? $registration->id) . '.pdf';
    //     $dir = public_path('welcome');
    //     if (!is_dir($dir)) {
    //         mkdir($dir, 0755, true);
    //     }

    //     $filePath = $dir . DIRECTORY_SEPARATOR . $fileName;

    //     Pdf::loadView('messages.welcome-whatsapp-pdf', [
    //         'registration' => $registration,
    //         'eventName' => config('app.name'),
    //     ])->setPaper('a4', 'portrait')->save($filePath);

    //     return [
    //         'file_name' => $fileName,
    //         'url' => url('welcome/' . $fileName),
    //     ];
    // }

    protected function normalizePhoneNumber(string $phoneNumber): string
    {
        $trimmed = trim($phoneNumber);
        if ($trimmed === '') {
            return '';
        }

        $normalized = preg_replace('/\\s+/', '', $trimmed);
        if (str_starts_with($normalized, '+')) {
            $normalized = '+' . preg_replace('/\\D+/', '', substr($normalized, 1));
            if (str_starts_with($normalized, '+91')) {
                $digits = substr($normalized, 3);
                return strlen($digits) === 10 ? '+91' . $digits : '';
            }

            $digits = substr($normalized, 1);
            return strlen($digits) >= 10 ? '+' . $digits : '';
        }

        $digitsOnly = preg_replace('/\\D+/', '', $normalized);
        if (str_starts_with($digitsOnly, '91') && strlen($digitsOnly) === 12) {
            return '+91' . substr($digitsOnly, 2);
        }

        if (strlen($digitsOnly) === 11 && str_starts_with($digitsOnly, '0')) {
            $digitsOnly = substr($digitsOnly, 1);
        }

        if (strlen($digitsOnly) === 10) {
            return '+91' . $digitsOnly;
        }

        return '';
    }
}
