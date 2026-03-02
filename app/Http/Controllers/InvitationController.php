<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Category;
use App\Models\ParticipationType;
use App\Models\User;
use App\Exports\InvitationSampleExport;
use App\Exports\InvitationImportErrorsExport;
use App\Imports\InvitationRawImport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;

class InvitationController extends Controller
{
    public function index(Request $request)
    {
        // Show the latest 20 invitations for the current inviter
        $invitations = Invitation::where('inviter_id', $request->user()->id)
            ->latest()
            ->take(20)
            ->get();

        $categories = Category::orderBy('name')->get();
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $importReports = [];
        $reportsDir = public_path('imports');
        if (is_dir($reportsDir)) {
            $files = glob($reportsDir . '/invitation-import-errors-*.xlsx') ?: [];
            $reportRows = [];
            foreach ($files as $filePath) {
                $fileName = basename($filePath);
                $reportRows[] = [
                    'name' => $fileName,
                    'url' => asset('imports/' . $fileName),
                    'timestamp' => filemtime($filePath) ?: 0,
                ];
            }
            usort($reportRows, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
            $importReports = $reportRows;
        }

        return view('invitations.index', compact('invitations', 'categories', 'participationTypes', 'importReports'));
    }

    /**
     * Show invitation history for the current inviter with filters.
     */
    public function history(Request $request)
    {
        $query = Invitation::with(['category', 'importedBy'])
            ->where('inviter_id', $request->user()->id);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($s) use ($q) {
                $s->where('invitee_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('participation_type')) {
            $query->where('participation_type', $request->participation_type);
        }

        if ($request->filled('import_source')) {
            $query->where('import_source', $request->import_source);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $invitations = $query->latest()->get();
        $categories = Category::orderBy('name')->get();
        $participationTypes = ParticipationType::orderBy('sort_order')->get();

        return view('invitations.history', compact('invitations', 'categories', 'participationTypes'));
    }

    /**
     * Show all invitations (for report/admin users) with advanced filters.
     * Supported filters: q (search), status, category_id, inviter_id, date_from, date_to
     */
    public function all(Request $request)
    {
        $query = Invitation::with(['inviter', 'category', 'importedBy']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($s) use ($q) {
                $s->where('invitee_name', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('inviter_id')) {
            $query->where('inviter_id', $request->inviter_id);
        }

        if ($request->filled('import_source')) {
            $query->where('import_source', $request->import_source);
        }

        if ($request->filled('imported_by')) {
            $query->where('imported_by', $request->imported_by);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $invitations = $query->latest()->paginate(50)->withQueryString();

        $categories = Category::orderBy('name')->get();
        $users = User::orderBy('name')->get(['id', 'name']);
        $importers = User::whereIn('id', Invitation::query()->whereNotNull('imported_by')->distinct()->pluck('imported_by'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('invitations.all', compact('invitations', 'categories', 'users', 'importers'));
    }

    public function store(Request $request)
    {
        // enforce English-only input for textual fields similar to registration
    $englishRule = "regex:/^[A-Za-z0-9\\s\\.\\-\\'\\,\\&\\(\\)\\/]+$/";

        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];

        $validated = $request->validate([
            'invitee_name' => ['required', 'string', 'max:255', $englishRule],
            'mobile' => ['required', 'string', 'max:20', 'unique:invitations,mobile', 'regex:/^[0-9+\\-\\s]{4,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
            'message' => ['nullable', 'string', 'max:500', $englishRule],
        ], [
            'invitee_name.regex' => 'Invitee name may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'message.regex' => 'Message may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'mobile.regex' => 'Mobile must contain only digits, spaces, + or - and be 4-20 characters long.',
        ]);

        $invitation = Invitation::create([
            'inviter_id' => $request->user()->id,
            'invitee_name' => $validated['invitee_name'],
            'mobile' => $validated['mobile'],
            'category_id' => $validated['category_id'] ?? null,
            'participation_type' => $validated['participation_type'],
            'import_source' => 'manual',
            'imported_by' => null,
            'email' => $validated['email'] ?? null,
            'message' => $validated['message'] ?? null,
            'token' => Str::uuid()->toString(),
            'status' => 'pending',
            'expires_at' => now()->addDays(60),
        ]);

        // Dispatch an event so listeners can send notifications (email/sms/whatsapp)
        event(new \App\Events\InvitationCreated($invitation));

        return redirect()
            ->route('invitations.index')
            ->with('status', 'Invitation drafted successfully. Share the invitation link to allow registration.');
    }

    public function downloadSample()
    {
        return Excel::download(new InvitationSampleExport(), 'invitation-import-sample.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
        ]);

        $sheets = Excel::toArray(new InvitationRawImport(), $request->file('import_file'));
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            return back()->withErrors(['import_file' => 'The uploaded file is empty.']);
        }

        $headers = array_map(function ($value) {
            $value = trim((string) $value);
            $value = strtolower($value);
            $value = preg_replace('/\s+/', '_', $value);
            return $value;
        }, $rows[0]);

        $headerMap = array_flip($headers);
        $requiredHeaders = ['invitee_name', 'mobile', 'participation_type'];
        foreach ($requiredHeaders as $requiredHeader) {
            if (!array_key_exists($requiredHeader, $headerMap)) {
                return back()->withErrors(['import_file' => 'Missing required header: ' . $requiredHeader]);
            }
        }

        $emailIndex = $headerMap['email'] ?? null;
        $categoryIndex = $headerMap['category_id'] ?? null;
        $participationIndex = $headerMap['participation_type'] ?? null;
        $messageIndex = $headerMap['message'] ?? null;

        $englishRule = "/^[A-Za-z0-9\\s\\.\\-\\'\\,\\&\\(\\)\\/]+$/";
        $mobileRule = "/^[0-9+\\-\\s]{4,20}$/";

        $errors = [];
        $validRows = [];
        $seenMobiles = [];
        $mobilesInFile = [];
        $validCategoryIds = Category::pluck('id')
            ->map(fn ($id) => (string) $id)
            ->flip()
            ->all();
        $validParticipationTypes = ParticipationType::pluck('slug')
            ->map(fn ($slug) => strtolower((string) $slug))
            ->flip()
            ->all();
        if (empty($validParticipationTypes)) {
            $validParticipationTypes = array_flip(['delegate', 'speaker', 'official', 'partner', 'sponsor']);
        }

        foreach (array_slice($rows, 1) as $index => $row) {
            $rowNumber = $index + 2;

            $inviteeName = trim((string) ($row[$headerMap['invitee_name']] ?? ''));
            $mobile = trim((string) ($row[$headerMap['mobile']] ?? ''));
            $email = $emailIndex !== null ? trim((string) ($row[$emailIndex] ?? '')) : '';
            $categoryId = $categoryIndex !== null ? trim((string) ($row[$categoryIndex] ?? '')) : '';
            $participationType = $participationIndex !== null ? strtolower(trim((string) ($row[$participationIndex] ?? ''))) : '';
            $message = $messageIndex !== null ? trim((string) ($row[$messageIndex] ?? '')) : '';

            if ($inviteeName === '' && $mobile === '' && $email === '' && $categoryId === '' && $participationType === '' && $message === '') {
                continue;
            }

            $rowErrors = [];

            if ($inviteeName === '') {
                $rowErrors[] = 'Invitee name is required.';
            } elseif (!preg_match($englishRule, $inviteeName)) {
                $rowErrors[] = 'Invitee name contains invalid characters.';
            }

            if ($mobile === '') {
                $rowErrors[] = 'Mobile is required.';
            } elseif (!preg_match($mobileRule, $mobile)) {
                $rowErrors[] = 'Mobile must contain only digits, spaces, + or - and be 4-20 characters long.';
            }

            if ($message !== '' && !preg_match($englishRule, $message)) {
                $rowErrors[] = 'Message contains invalid characters.';
            }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $rowErrors[] = 'Email is invalid.';
            }

            if ($categoryId !== '') {
                if (!ctype_digit($categoryId)) {
                    $rowErrors[] = 'Category ID must be numeric.';
                } elseif (!isset($validCategoryIds[$categoryId])) {
                    $rowErrors[] = 'Category ID not found.';
                }
            }

            if ($participationType === '') {
                $rowErrors[] = 'Participation type is required.';
            } elseif (!isset($validParticipationTypes[$participationType])) {
                $rowErrors[] = 'Participation type is invalid.';
            }

            if ($mobile !== '') {
                $mobileKey = strtolower($mobile);
                if (isset($seenMobiles[$mobileKey])) {
                    $rowErrors[] = 'Duplicate mobile in file.';
                } else {
                    $seenMobiles[$mobileKey] = true;
                    $mobilesInFile[] = $mobile;
                }
            }

            if ($rowErrors) {
                $errors[] = [
                    'row' => $rowNumber,
                    'invitee_name' => $inviteeName,
                    'mobile' => $mobile,
                    'email' => $email,
                    'category_id' => $categoryId,
                    'participation_type' => $participationType,
                    'message' => $message,
                    'error' => implode(' ', $rowErrors),
                ];
                continue;
            }

            $validRows[] = [
                'row' => $rowNumber,
                'invitee_name' => $inviteeName,
                'mobile' => $mobile,
                'email' => $email,
                'category_id' => $categoryId,
                'participation_type' => $participationType,
                'message' => $message,
            ];
        }

        $existingMobiles = [];
        if ($mobilesInFile) {
            $existingMobiles = Invitation::whereIn('mobile', $mobilesInFile)
                ->pluck('mobile')
                ->map(fn ($value) => strtolower($value))
                ->flip()
                ->all();
        }

        $createdCount = 0;
        foreach ($validRows as $row) {
            $mobileKey = strtolower($row['mobile']);
            if (isset($existingMobiles[$mobileKey])) {
                $errors[] = [
                    'row' => $row['row'],
                    'invitee_name' => $row['invitee_name'],
                    'mobile' => $row['mobile'],
                    'email' => $row['email'],
                    'category_id' => $row['category_id'],
                    'participation_type' => $row['participation_type'],
                    'message' => $row['message'],
                    'error' => 'Mobile already exists.',
                ];
                continue;
            }

            $invitation = Invitation::create([
                'inviter_id' => $request->user()->id,
                'invitee_name' => $row['invitee_name'],
                'mobile' => $row['mobile'],
                'category_id' => $row['category_id'] !== '' ? $row['category_id'] : null,
                'participation_type' => $row['participation_type'],
                'import_source' => 'excel',
                'imported_by' => $request->user()->id,
                'email' => $row['email'] !== '' ? $row['email'] : null,
                'message' => $row['message'] !== '' ? $row['message'] : null,
                'token' => Str::uuid()->toString(),
                'status' => 'pending',
                'expires_at' => now()->addDays(7),
            ]);

            event(new \App\Events\InvitationCreated($invitation));
            $createdCount++;
        }

        $reportUrl = null;
        if ($errors) {
            $dir = public_path('imports');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $fileName = 'invitation-import-errors-' . now()->format('Ymd-His') . '.xlsx';
            $filePath = $dir . '/' . $fileName;
            $export = new InvitationImportErrorsExport($errors);
            $binary = Excel::raw($export, ExcelFormat::XLSX);
            file_put_contents($filePath, $binary);

            $reportUrl = asset('imports/' . $fileName);
        }

        return redirect()
            ->route('invitations.index')
            ->with('import_summary', [
                'created' => $createdCount,
                'skipped' => count($errors),
                'report_url' => $reportUrl,
            ]);
    }
}
