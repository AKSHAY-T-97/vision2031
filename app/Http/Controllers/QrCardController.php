<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCardController extends Controller
{
    public function show(Request $request)
    {
        $registration = Registration::with('invitation')
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $isApproved = ($registration->approval_status ?? 'approved') === 'approved';
        $qrSvg = null;
        if ($isApproved) {
            $qrSvg = QrCode::format('svg')
                ->size(220)
                ->margin(1)
                ->generate($registration->qr_payload);
        }

        return view('qr.show', compact('registration', 'qrSvg', 'isApproved'));
    }

    public function download(Request $request)
    {
        $registration = Registration::where('user_id', $request->user()->id)->firstOrFail();
        $isApproved = ($registration->approval_status ?? 'approved') === 'approved';
        if (!$isApproved) {
            return redirect()
                ->route('qr.card')
                ->with('status', 'Your registration is pending approval. QR download is available after approval.');
        }

        $svg = QrCode::format('svg')
            ->size(400)
            ->margin(2)
            ->generate($registration->qr_payload);

        $fileName = $registration->registration_code . '-qr.svg';

        return response($svg)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', "attachment; filename=\"{$fileName}\"");
    }
}
