<?php

namespace App\Http\Controllers;

use App\Models\ParticipationType;
use App\Models\RegistrationKey;
use App\Exports\InvitationKeysSampleExport;
use App\Services\InvitationNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class InvitationKeyController extends Controller
{
    public function index(Request $request)
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $scope = $request->user()->user_type === 'report' ? 'report' : 'inviter';
        $batchQuery = RegistrationKey::query()
            ->where('source', 'invitation')
            ->whereNotNull('batch_code');

        if ($request->user()->user_type === 'inviter') {
            $batchQuery->where('created_by', $request->user()->id);
        }

        $batches = $batchQuery
            ->selectRaw('batch_code, MIN(created_at) as created_at')
            ->groupBy('batch_code')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function ($batch) {
                $stats = RegistrationKey::where('batch_code', $batch->batch_code)
                    ->selectRaw('COUNT(*) as total')
                    ->selectRaw('SUM(CASE WHEN status = "used" THEN 1 ELSE 0 END) as used_count')
                    ->selectRaw('SUM(CASE WHEN status = "inactive" THEN 1 ELSE 0 END) as inactive_count')
                    ->first();

                return [
                    'batch_code' => $batch->batch_code,
                    'created_at' => $batch->created_at,
                    'total' => (int) ($stats->total ?? 0),
                    'used' => (int) ($stats->used_count ?? 0),
                    'inactive' => (int) ($stats->inactive_count ?? 0),
                ];
            });

        return view('invitation-keys.index', compact('participationTypes', 'scope', 'batches'));
    }

    public function import(Request $request, InvitationNotifier $notifier)
    {
        $validated = $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
            'send_email' => ['nullable', 'boolean'],
            'send_sms' => ['nullable', 'boolean'],
            'send_whatsapp' => ['nullable', 'boolean'],
        ]);
        $sendEmail = $request->boolean('send_email');
        $sendSms = $request->boolean('send_sms');
        $sendWhatsApp = $request->boolean('send_whatsapp');
        if (!$sendEmail && !$sendSms && !$sendWhatsApp) {
            return back()->withErrors(['import_file' => 'Select at least one channel (email, SMS, or WhatsApp).']);
        }

        $sheets = Excel::toArray([], $request->file('import_file'));
        if (empty($sheets) || empty($sheets[0])) {
            return back()->withErrors(['import_file' => 'The uploaded file is empty.']);
        }

        $rows = $sheets[0];
        $header = array_map('trim', array_map('strtolower', array_shift($rows)));
        $requiredHeaders = ['name', 'mobile', 'email', 'participation_type', 'count'];

        $headerMap = [];
        foreach ($header as $idx => $name) {
            if ($name !== '') {
                $headerMap[$name] = $idx;
            }
        }
        foreach ($requiredHeaders as $requiredHeader) {
            if (!array_key_exists($requiredHeader, $headerMap)) {
                return back()->withErrors(['import_file' => 'Missing required header: ' . $requiredHeader]);
            }
        }

        $participationTypeMap = ParticipationType::pluck('name', 'slug');
        $participationOptions = $participationTypeMap->keys()->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $batchCode = 'INV-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(4));
        $createdBy = $request->user()->id;
        $created = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $name = trim((string) ($row[$headerMap['name']] ?? ''));
            $mobile = trim((string) ($row[$headerMap['mobile']] ?? ''));
            $email = trim((string) ($row[$headerMap['email']] ?? ''));
            $participationType = trim((string) ($row[$headerMap['participation_type']] ?? ''));
            $count = (int) trim((string) ($row[$headerMap['count']] ?? '0'));
            $participationLabel = $participationTypeMap[$participationType] ?? $participationType;

            if ($name === '' || $mobile === '' || $participationType === '' || $count < 1) {
                $skipped++;
                continue;
            }
            if (!preg_match('/^[0-9+\-\s]{4,20}$/', $mobile)) {
                $skipped++;
                continue;
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }
            if (!in_array($participationType, $participationOptions, true)) {
                $skipped++;
                continue;
            }
            if ($count > 200) {
                $skipped++;
                continue;
            }

            $generated = [];
            $keysForEmail = [];
            $rowsToInsert = [];
            for ($i = 0; $i < $count; $i++) {
                do {
                    $code = 'INV-' . strtoupper(Str::random(8));
                } while (isset($generated[$code]) || RegistrationKey::where('code', $code)->exists());

                $generated[$code] = true;
                $keysForEmail[] = [
                    'code' => $code,
                    'type' => $participationLabel,
                ];
                $rowsToInsert[] = [
                    'code' => $code,
                    'participation_type' => $participationType,
                    'source' => 'invitation',
                    'issued_to_mobile' => $mobile,
                    'issued_to_email' => $email ?: null,
                    'issued_to_name' => $name,
                    'batch_code' => $batchCode,
                    'status' => 'active',
                    'created_by' => $createdBy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            RegistrationKey::insert($rowsToInsert);
            $created += count($rowsToInsert);

            $keysList = implode(', ', array_keys($generated));
            $eventLink = route('event.registration');
            $smsBody = view('messages.invitation_keys_sms', [
                'keys' => $keysList,
                'link' => $eventLink,
            ])->render();
            $whatsAppBody = view('messages.invitation_keys_whatsapp', [
                'keys' => $keysList,
                'link' => $eventLink,
            ])->render();

            if ($sendEmail && $email !== '') {
                $notifier->sendEmail($email, 'Nomination of Officials for Participation in Kerala AI FUTURECON 2026', [
                    'subject' => 'Nomination of Officials for Participation in Kerala AI FUTURECON 2026',
                    'name' => $name,
                    'registration_type' => $participationLabel,
                    'count' => $count,
                    'keys_list' => $keysList,
                    'keys' => $keysForEmail,
                    'link' => $eventLink,
                ]);
            }
            if ($sendSms) {
                $notifier->sendSms($mobile, $smsBody);
            }
            if ($sendWhatsApp) {
                $notifier->sendWhatsApp($mobile, $whatsAppBody);
            }
        }

        return back()->with('status', "Generated {$created} key(s). Skipped {$skipped} row(s). Batch: {$batchCode}");
    }

    public function data(Request $request)
    {
        $columns = [
            'code',
            'participation_type',
            'status',
            'issued_to_mobile',
            'issued_to_email',
            'batch_code',
            'used_by_registration_id',
            'created_at',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $baseQuery = RegistrationKey::with(['usedRegistration'])
            ->where('source', 'invitation');

        if ($request->user()->user_type === 'inviter') {
            $baseQuery->where('created_by', $request->user()->id);
        }

        if ($request->filled('status')) {
            $baseQuery->where('status', $request->status);
        }

        $query = clone $baseQuery;

        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('participation_type', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('issued_to_mobile', 'like', "%{$search}%")
                    ->orWhere('issued_to_email', 'like', "%{$search}%")
                    ->orWhere('batch_code', 'like', "%{$search}%");
            });
        }

        $recordsTotal = (clone $baseQuery)->count();
        $recordsFiltered = $query->count();

        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'created_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        $data = $rows->map(function ($key) use ($participationTypeMap) {
            $status = $key->status === 'used'
                ? '<span class="badge text-bg-success">Used</span>'
                : ($key->status === 'inactive' ? '<span class="badge text-bg-secondary">Inactive</span>' : '<span class="badge text-bg-warning">Active</span>');
            $participationType = $key->participation_type
                ? ($participationTypeMap[$key->participation_type] ?? $key->participation_type)
                : '-';
            $issuedTo = e($key->issued_to_name ?? '-') . '<br>' . e($key->issued_to_mobile ?? '-')
                . '<br><small class="text-muted">' . e($key->issued_to_email ?? '-') . '</small>';
            $usedReg = $key->usedRegistration;
            $registered = $usedReg
                ? '<strong>' . e($usedReg->registration_code) . '</strong><br>' . e($usedReg->full_name)
                : '<span class="text-muted">-</span>';

            return [
                'code' => '<strong>' . e($key->code) . '</strong>'
                    . '<button type="button" class="btn btn-sm btn-outline-secondary ms-2 js-copy-key" data-key="' . e($key->code) . '"'
                    . ' title="Copy key" aria-label="Copy key"><i class="bi bi-clipboard"></i></button>',
                'participation_type' => e($participationType),
                'status' => $status,
                'issued_to' => $issuedTo,
                'batch_code' => e($key->batch_code ?? '-'),
                'registered' => $registered,
                'created_at' => $key->created_at?->format('Y-m-d H:i') ?? '',
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function downloadSample()
    {
        return Excel::download(new InvitationKeysSampleExport(), 'invitation-keys-sample.xlsx');
    }

    public function export(Request $request)
    {
        $fileName = 'invitation-keys-' . now()->format('Ymd_His') . '.csv';
        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        $query = RegistrationKey::with(['usedRegistration'])
            ->where('source', 'invitation');

        if ($request->user()->user_type === 'inviter') {
            $query->where('created_by', $request->user()->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $keys = $query->orderByDesc('created_at')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($keys, $participationTypeMap) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Key',
                'Participation Type',
                'Status',
                'Issued To Name',
                'Issued To Mobile',
                'Issued To Email',
                'Batch',
                'Used Registration Code',
                'Used Name',
                'Created At',
            ]);

            foreach ($keys as $key) {
                $usedReg = $key->usedRegistration;
                $participationType = $key->participation_type
                    ? ($participationTypeMap[$key->participation_type] ?? $key->participation_type)
                    : '-';

                fputcsv($handle, [
                    $key->code,
                    $participationType,
                    $key->status,
                    $key->issued_to_name ?? '',
                    $key->issued_to_mobile ?? '',
                    $key->issued_to_email ?? '',
                    $key->batch_code ?? '',
                    $usedReg?->registration_code ?? '',
                    $usedReg?->full_name ?? '',
                    $key->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function batchDetails(Request $request, string $batchCode)
    {
        $query = RegistrationKey::with(['usedRegistration'])
            ->where('source', 'invitation')
            ->where('batch_code', $batchCode);

        if ($request->user()->user_type === 'inviter') {
            $query->where('created_by', $request->user()->id);
        }

        $keys = $query->orderByDesc('created_at')
            ->limit(200)
            ->get();

        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        $data = $keys->map(function ($key) use ($participationTypeMap) {
            $usedReg = $key->usedRegistration;

            return [
                'code' => $key->code,
                'status' => $key->status,
                'participation_type' => $key->participation_type
                    ? ($participationTypeMap[$key->participation_type] ?? $key->participation_type)
                    : '-',
                'issued_to_name' => $key->issued_to_name ?? '-',
                'issued_to_mobile' => $key->issued_to_mobile ?? '-',
                'issued_to_email' => $key->issued_to_email ?? '-',
                'registered' => $usedReg
                    ? $usedReg->registration_code . ' - ' . $usedReg->full_name
                    : '-',
                'created_at' => $key->created_at?->format('Y-m-d H:i') ?? '',
            ];
        });

        return response()->json([
            'batch_code' => $batchCode,
            'count' => $keys->count(),
            'keys' => $data,
        ]);
    }
}
