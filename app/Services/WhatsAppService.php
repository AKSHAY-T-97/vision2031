<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function sendDocumentTemplate(
        string $phoneNumber,
        string $templateName,
        string $documentUrl,
        string $fileName,
        array $bodyParams = []
    ): array {
        $normalizedNumber = $this->normalizePhoneNumber($phoneNumber);
        if ($normalizedNumber === '') {
            return [
                'ok' => false,
                'message' => 'Invalid phone number for WhatsApp.',
            ];
        }

        $apiUrl = env('WHATSAPP_API_URL');
        $apiKey = env('WHATSAPP_API_KEY');
        $language = env('WHATSAPP_LANGUAGE', 'en');

        if (!$apiUrl || !$apiKey || !$templateName || !$documentUrl || !$fileName) {
            return [
                'ok' => false,
                'message' => 'WhatsApp service is not configured.',
            ];
        }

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
                                    'link' => $documentUrl,
                                    'filename' => $fileName,
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => array_map(function ($value) {
                            return [
                                'type' => 'text',
                                'text' => (string) $value,
                            ];
                        }, $bodyParams),
                    ],
                ],
            ],
        ];

        Log::info('WhatsApp payload', [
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

    public function sendTemplate(string $phoneNumber, string $templateName, array $bodyParams = []): array
    {
        $normalizedNumber = $this->normalizePhoneNumber($phoneNumber);
        if ($normalizedNumber === '') {
            return [
                'ok' => false,
                'message' => 'Invalid phone number for WhatsApp.',
            ];
        }

        $apiUrl = env('WHATSAPP_API_URL');
        $apiKey = env('WHATSAPP_API_KEY');
        $language = env('WHATSAPP_LANGUAGE', 'en');

        if (!$apiUrl || !$apiKey || !$templateName) {
            return [
                'ok' => false,
                'message' => 'WhatsApp service is not configured.',
            ];
        }

        $payload = [
            'phoneNumber' => $normalizedNumber,
            'template' => [
                'name' => $templateName,
                'language' => [
                    'code' => $language,
                ],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => array_map(function ($value) {
                            return [
                                'type' => 'text',
                                'text' => (string) $value,
                            ];
                        }, $bodyParams),
                    ],
                ],
            ],
        ];

        Log::info('WhatsApp payload', [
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

    public function sendIdCard(string $phoneNumber, string $templateName, string $documentUrl, string $fileName, array $bodyParams = []): array
    {
        $normalizedNumber = $this->normalizePhoneNumber($phoneNumber);
        if ($normalizedNumber === '') {
            return [
                'ok' => false,
                'message' => 'Invalid phone number for WhatsApp.',
            ];
        }

        $apiUrl = env('WHATSAPP_API_URL');
        $apiKey = env('WHATSAPP_API_KEY');
        $language = env('WHATSAPP_LANGUAGE', 'en');

        if (!$apiUrl || !$apiKey || !$templateName) {
            return [
                'ok' => false,
                'message' => 'WhatsApp service is not configured.',
            ];
        }

        $payload = [
            'phoneNumber' => $normalizedNumber,
            // 'phoneNumber' => '+919633895528', // Temporary override for testing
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
                                    'link' => $documentUrl,
                                    // 'link' => 'https://registration.keralaaifuturecon.in/AIK-260116-1XCD.pdf',
                                    'filename' => $fileName,
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'body',
                        'parameters' => array_map(function ($value) {
                            return [
                                'type' => 'text',
                                'text' => (string) $value,
                            ];
                        }, $bodyParams),
                    ],
                ],
            ],
        ];

        Log::info('WhatsApp payload', [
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

    public function normalizePhoneNumber(string $phoneNumber): string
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
