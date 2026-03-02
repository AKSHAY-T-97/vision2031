<?php

namespace App\Http\Controllers;

use App\Models\ParticipationType;
use App\Models\GateSession;
use App\Models\Registration;
use App\Models\RegistrationIdCard;
use App\Models\RegistrationWhatsAppLog;
use App\Services\WhatsAppService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class IdCardController extends Controller
{
    public function generate(Request $request, Registration $registration)
    {
        $this->ensureApproved($registration);

        return $this->generateForRegistration($request, $registration);
    }

    public function generateByCode(Request $request, string $registration_code)
    {
        $registration = Registration::where('registration_code', $registration_code)->firstOrFail();
        $this->ensureApproved($registration);

        return $this->generateForRegistration($request, $registration);
    }

    public function bulkGenerate(Request $request)
    {
        dd('Bulk generation is disabled temporarily.');
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'last_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $limit = (int) ($validated['limit'] ?? 25);
        $lastId = (int) ($validated['last_id'] ?? 0);

        $query = Registration::where('registration_type', 'self')
            ->where('approval_status', 'approved')
            ->whereDoesntHave('idCard')
            ->where('id', '>', $lastId)
            ->orderBy('id')
            ->take($limit);

        $registrations = $query->get();
        $processed = 0;
        $nextLastId = $lastId;

        foreach ($registrations as $registration) {
            $this->generateAndStore($request, $registration);
            $processed++;
            $nextLastId = $registration->id;
        }

        $remaining = Registration::where('registration_type', 'self')
            ->where('approval_status', 'approved')
            ->whereDoesntHave('idCard')
            ->where('id', '>', $nextLastId)
            ->count();

        return response()->json([
            'processed' => $processed,
            'last_id' => $nextLastId,
            'remaining' => $remaining,
        ]);
    }

    public function sendWhatsApp(Request $request, Registration $registration)
    {
        Log::info('WhatsApp send requested.', [
            'registration_id' => $registration->id,
            'mobile' => $registration->mobile,
            'user_id' => $request->user()?->id,
        ]);
        $this->ensureApproved($registration);

        $idCard = RegistrationIdCard::where('registration_id', $registration->id)->first();
        if (!$idCard) {
            return response()->json(['message' => 'ID card not generated yet.'], 422);
        }

        $filePath = public_path('idcard' . DIRECTORY_SEPARATOR . $idCard->file_name);
        if (!is_file($filePath)) {
            return response()->json(['message' => 'ID card file missing.'], 422);
        }

        $documentUrl = url('idcard/' . $idCard->file_name);
        $templateName = env('IDCARD_WHATSAPP_TEMPLATE_NAME');
        $service = app(WhatsAppService::class);
        $gateName = $registration->gate?->name ?? 'NA';
        $sessionName = $registration->gateSession?->name ?? 'NA';
        $sessionTime = $this->formatSessionTime($registration->gateSession) ?? 'NA';

        $response = $service->sendIdCard(
            $registration->whatsapp_number ?? $registration->mobile,
            $templateName ?? '',
            $documentUrl,
            $idCard->file_name,
            [
                $gateName,
                $sessionName,
                $sessionTime,
                $registration->registration_code ?? 'NA',
                $registration->id ?? 'NA',
                
            ]
        );

        if (!$response['ok']) {
            RegistrationWhatsAppLog::create([
                'registration_id' => $registration->id,
                'phone' => $registration->mobile,
                'status' => 'failed',
                'response' => $response,
                'sent_by' => $request->user()?->id,
                'sent_at' => now(),
            ]);
            Log::warning('WhatsApp send failed for registration.', [
                'registration_id' => $registration->id,
                'mobile' => $registration->mobile,
                'status' => $response['status'] ?? null,
                'response' => $response['body'] ?? null,
            ]);
            return response()->json([
                'message' => 'Failed to send WhatsApp message.',
                'status' => $response['status'] ?? null,
                'response' => $response['body'] ?? null,
            ], 500);
        }

        RegistrationWhatsAppLog::create([
            'registration_id' => $registration->id,
            'phone' => $registration->mobile,
            'status' => 'sent',
            'response' => $response,
            'sent_by' => $request->user()?->id,
            'sent_at' => now(),
        ]);

        return response()->json(['message' => 'WhatsApp message sent.']);
    }

    protected function generateForRegistration(Request $request, Registration $registration)
    {
        $forceRegenerate = $request->boolean('regenerate');
        $existing = RegistrationIdCard::where('registration_id', $registration->id)->first();
        // if ($existing) {
        //     $existingPath = public_path('idcard' . DIRECTORY_SEPARATOR . $existing->file_name);
        //     if (is_file($existingPath) && !$forceRegenerate) {
        //         return response()->file($existingPath);
        //     }
        //     if (!is_file($existingPath) && !$forceRegenerate) {
        //         return back()->with('error', 'ID card file is missing for this registration.');
        //     }
        // }

        $filePath = $this->generateAndStore($request, $registration);

        return response()->file($filePath);
    }

    protected function generateAndStore(Request $request, Registration $registration): string
    {
        $fileName = $registration->registration_code . '.pdf';
        $dir = public_path('idcard');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $dir . DIRECTORY_SEPARATOR . $fileName;
        $participationType = $registration->participation_type;
        $participationLabel = $participationType
            ? (ParticipationType::where('slug', $participationType)->value('name') ?? $participationType)
            : '-';
        $sessionTime = $this->formatSessionTime($registration->gateSession);
        $templateImage = 'file://' . public_path('id_card_template.jpg');
        $qrPayload = $registration->qr_payload
            ?: ($registration->registration_code ?: $registration->mobile);
        $qrPng = QrCode::format('png')
            ->size(200)
            ->margin(1)
            ->generate($qrPayload);
        $qrBase64 = base64_encode($qrPng);

        Pdf::loadView('id-cards/single', [
            'registration' => $registration,
            'participationType' => $participationLabel,
            'sessionTime' => $sessionTime,
            'templateImage' => $templateImage,
            'qrBase64' => $qrBase64,
        ])->setPaper('a4', 'portrait')->save($filePath);

        RegistrationIdCard::updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'file_name' => $fileName,
                'generated_by' => $request->user()?->id,
                'generated_at' => now(),
            ]
        );

        return $filePath;
    }

    // Public wrapper so other controllers can trigger generation programmatically
    public function generateAndSave(Request $request, Registration $registration): ?string
    {
        try {
            return $this->generateAndStore($request, $registration);
        } catch (\Throwable $e) {
            Log::error('Failed to generate ID card programmatically.', [
                'registration_id' => $registration->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    protected function ensureApproved(Registration $registration): void
    {
        if (($registration->approval_status ?? 'approved') !== 'approved') {
            abort(403, 'ID card generation is only available for approved registrations.');
        }
    }

    protected function formatSessionTime(?GateSession $session): ?string
    {
        if (!$session || (!$session->start_at && !$session->end_at)) {
            return null;
        }

        $start = $session->start_at;
        $end = $session->end_at;

        if ($start && $end) {
            if ($start->isSameDay($end)) {
                return $start->format('d M Y, h:i A') . ' - ' . $end->format('h:i A');
            }

            return $start->format('d M Y, h:i A') . ' - ' . $end->format('d M Y, h:i A');
        }

        $single = $start ?? $end;

        return $single ? $single->format('d M Y, h:i A') : null;
    }
}
