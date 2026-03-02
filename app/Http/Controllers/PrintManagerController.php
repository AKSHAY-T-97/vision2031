<?php

namespace App\Http\Controllers;

use App\Models\OrganizationType;
use App\Models\ParticipationType;
use App\Models\PrintTemplate;
use App\Models\Registration;
use App\Models\Gate;
use App\Models\GateSession;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PrintManagerController extends Controller
{
    protected const DEFAULT_CHUNK_SIZE = 200;

    public function index()
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();
        $gateSessions = GateSession::orderBy('name')->get();
        $templates = PrintTemplate::orderByDesc('is_default')->orderBy('name')->get();
        $defaultTemplate = $templates->firstWhere('is_default', true) ?? $templates->first();

        return view('print-manager.index', compact('participationTypes', 'organizationTypes', 'gates', 'gateSessions', 'templates', 'defaultTemplate'));
    }

    public function data(Request $request)
    {
        $columns = [
            'id',
            'registration_code',
            'participation_type',
            'mobile',
            'organization',
            'gate_session_id',
            'print_status',
            'last_printed_at',
            'created_at',
            'id',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = $this->filteredQuery($request);

        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('registration_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%");
            });
        }

        $recordsTotal = Registration::where('approval_status', 'approved')->count();
        $recordsFiltered = $query->count();

        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'created_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        $templateId = $request->input('template_id');
        $data = $rows->map(function ($r) use ($participationTypeMap, $templateId) {
            $participationType = $r->participation_type
                ? ($participationTypeMap[$r->participation_type] ?? $r->participation_type)
                : '-';
            $printUrl = route('print-manager.registrations.print', $r);
            if (!empty($templateId)) {
                $printUrl .= '?template_id=' . urlencode($templateId);
            }
            $printStatus = ($r->prints_count ?? 0) > 0
                ? '<span class="badge text-bg-success">Printed</span>'
                : '<span class="badge text-bg-secondary">Not printed</span>';

            return [
                'select' => '<input type="checkbox" class="form-check-input js-select-registration" value="' . e($r->id) . '">',
                'registration' => '<strong>' . e($r->registration_code) . '</strong><br><span class="text-muted">' . e($r->full_name) . '</span>',
                'participation_type' => e($participationType),
                'contact' => e($r->mobile) . '<br><small class="text-muted">' . e($r->email ?? '-') . '</small>',
                'organization' => e($r->organization ?? '-') . '<br><small class="text-muted">' . e($r->designation ?? '') . '</small>',
                'gate_session' => e($r->gate?->name ?? '—') . '<br><small class="text-muted">' . e($r->gateSession?->name ?? '—') . '</small>',
                'print_status' => $printStatus,
                'last_printed_at' => $r->last_printed_at?->format('Y-m-d H:i') ?? '—',
                'created_at' => $r->created_at?->format('Y-m-d H:i') ?? '',
                'actions' => '<a class="btn btn-sm btn-outline-primary" target="_blank" href="' . e($printUrl) . '">Print PDF</a>',
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function printSingle(Registration $registration)
    {
        abort_if($registration->approval_status !== 'approved', 403, 'This registration is not approved for printing.');

        $registration->increment('prints_count');
        $registration->print_status = 'printed';
        $registration->last_printed_at = now();
        $registration->printed_by_id = Auth::id();
        $registration->save();

        $template = $this->resolveTemplate(request());

        return $this->renderPdf(collect([$registration]), $registration->registration_code . '-id-card.pdf', $template);
    }

    public function printBulk(Request $request)
    {
        $validated = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1'],
            'registration_ids.*' => ['integer', 'exists:registrations,id'],
            'chunk_size' => ['nullable', 'integer', 'min:20', 'max:1000'],
        ]);

        $query = Registration::whereIn('id', $validated['registration_ids'])
            ->where('approval_status', 'approved')
            ->orderBy('id');
        $total = (int) $query->count();

        if ($total === 0) {
            return back()->with('error', 'No approved registrations selected for printing.');
        }

        $chunkSize = $this->resolveChunkSize($request);

        $template = $this->resolveTemplate($request);

        if ($total <= $chunkSize) {
            $registrations = $query->get();
            $this->markPrinted($registrations->pluck('id')->all());

            return $this->renderPdf($registrations, $this->withTimestamp('bulk-id-cards.pdf'), $template);
        }

        $timestampedPrefix = $this->withTimestamp('selected-id-cards');
        $files = $this->generateChunkedPdfs($query, $timestampedPrefix, $chunkSize, $template);

        return $this->zipAndDownload($files, $timestampedPrefix . '.zip');
    }

    public function printFiltered(Request $request)
    {
        $request->validate([
            'chunk_size' => ['nullable', 'integer', 'min:20', 'max:1000'],
        ]);

        $query = $this->filteredQuery($request);
        $total = (int) $query->count();

        if ($total === 0) {
            return back()->with('error', 'No registrations found for the selected filters.');
        }

        $query->orderBy('id');

        $chunkSize = $this->resolveChunkSize($request);

        $template = $this->resolveTemplate($request);

        if ($total <= $chunkSize) {
            $registrations = $query->get();
            $this->markPrinted($registrations->pluck('id')->all());

            return $this->renderPdf($registrations, $this->withTimestamp('filtered-id-cards.pdf'), $template);
        }

        $timestampedPrefix = $this->withTimestamp('filtered-id-cards');
        $files = $this->generateChunkedPdfs($query, $timestampedPrefix, $chunkSize, $template);

        return $this->zipAndDownload($files, $timestampedPrefix . '.zip');
    }

    protected function renderPdf($registrations, string $fileName, PrintTemplate $template)
    {
        $cards = $this->buildCards($registrations);
        $useCategoryTemplateImage = (bool) env('PRINT_TEMPLATE_IMAGE', false);
        $templateImageExtension = env('PRINT_TEMPLATE_IMAGE_EXT', 'png');
        $pdf = Pdf::loadView('print-manager/bulk-pdf', [
            'cards' => $cards,
            'eventName' => config('app.name'),
            'template' => $template,
            'useCategoryTemplateImage' => $useCategoryTemplateImage,
            'templateImageExtension' => $templateImageExtension,
        ])->setPaper($template->paperSize(), $template->orientation ?? 'portrait');

        return $pdf->stream($fileName);
    }

    protected function buildCards($registrations)
    {
        $participationTypeMap = ParticipationType::pluck('name', 'slug');
        $registrations = $registrations instanceof \Illuminate\Support\Collection
            ? $registrations
            : collect($registrations);

        $registrations->each(function ($registration) {
            if ($registration instanceof Registration) {
                $registration->loadMissing(['gate', 'gateSession']);
            }
        });

        return $registrations->map(function ($registration) use ($participationTypeMap) {
            $qrPng = QrCode::format('png')
                ->size(140)
                ->margin(1)
                ->generate($registration->qr_payload);

            return [
                'registration' => $registration,
                'participation' => $participationTypeMap[$registration->participation_type] ?? $registration->participation_type,
                'qr_base64' => base64_encode($qrPng),
                'gate_name' => $registration->gate?->name,
                'session_name' => $registration->gateSession?->name,
                'session_time' => $this->formatSessionTime($registration->gateSession),
            ];
        });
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

    protected function generateChunkedPdfs($query, string $prefix, int $chunkSize, PrintTemplate $template): array
    {
        $files = [];
        $dir = $this->ensurePrintDir();
        $index = 1;

        $query->chunk($chunkSize, function ($chunk) use (&$files, &$index, $dir, $prefix, $template) {
            if ($chunk->isEmpty()) {
                return;
            }

            $fileName = $prefix . '-' . str_pad((string) $index, 3, '0', STR_PAD_LEFT) . '.pdf';
            $filePath = $dir . DIRECTORY_SEPARATOR . $fileName;

            $this->buildPdfFile($chunk, $filePath, $template);
            $this->markPrinted($chunk->pluck('id')->all());

            $files[] = [
                'path' => $filePath,
                'name' => $fileName,
            ];
            $index++;
        });

        return $files;
    }

    protected function buildPdfFile($registrations, string $filePath, PrintTemplate $template): void
    {
        $cards = $this->buildCards($registrations);
        $useCategoryTemplateImage = (bool) env('PRINT_TEMPLATE_IMAGE', false);
        $templateImageExtension = env('PRINT_TEMPLATE_IMAGE_EXT', 'png');

        Pdf::loadView('print-manager/bulk-pdf', [
            'cards' => $cards,
            'eventName' => config('app.name'),
            'template' => $template,
            'useCategoryTemplateImage' => $useCategoryTemplateImage,
            'templateImageExtension' => $templateImageExtension,
        ])->setPaper($template->paperSize(), $template->orientation ?? 'portrait')
            ->save($filePath);
    }

    protected function ensurePrintDir(): string
    {
        $dir = storage_path('app/prints');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    protected function zipAndDownload(array $files, string $zipName)
    {
        if (empty($files)) {
            return back()->with('error', 'No registrations found for printing.');
        }

        $dir = $this->ensurePrintDir();
        $zipPath = $dir . DIRECTORY_SEPARATOR . $zipName;
        $zip = new \ZipArchive();

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Unable to create bulk print archive.');
        }

        foreach ($files as $file) {
            if (!empty($file['path']) && file_exists($file['path'])) {
                $zip->addFile($file['path'], $file['name']);
            }
        }

        $zip->close();

        foreach ($files as $file) {
            if (!empty($file['path']) && file_exists($file['path'])) {
                unlink($file['path']);
            }
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    protected function markPrinted(array $ids): void
    {
        if (empty($ids)) {
            return;
        }

        Registration::whereIn('id', $ids)->update([
            'prints_count' => DB::raw('COALESCE(prints_count, 0) + 1'),
            'print_status' => 'printed',
            'last_printed_at' => now(),
            'printed_by_id' => Auth::id(),
        ]);
    }

    protected function withTimestamp(string $baseName): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $extension = pathinfo($baseName, PATHINFO_EXTENSION);
        $name = pathinfo($baseName, PATHINFO_FILENAME);

        if ($extension === '') {
            return $name . '-' . $timestamp;
        }

        return $name . '-' . $timestamp . '.' . $extension;
    }

    protected function filteredQuery(Request $request)
    {
        $query = Registration::query()
            ->with(['gate', 'gateSession'])
            ->where('approval_status', 'approved');

        if ($request->filled('registration_code')) {
            $query->where('registration_code', 'like', '%' . $request->registration_code . '%');
        }

        if ($request->filled('registration_id')) {
            $query->where('id', $request->registration_id);
        }

        if ($request->filled('full_name')) {
            $query->where('full_name', 'like', '%' . $request->full_name . '%');
        }

        if ($request->filled('mobile')) {
            $query->where('mobile', 'like', '%' . $request->mobile . '%');
        }

        if ($request->filled('participation_type')) {
            $query->where('participation_type', $request->participation_type);
        }

        if ($request->filled('organization')) {
            $query->where('organization', 'like', '%' . $request->organization . '%');
        }

        if ($request->filled('organization_type')) {
            $query->where('organization_type', $request->organization_type);
        }

        if ($request->filled('gate_id')) {
            $query->where('gate_id', $request->gate_id);
        }

        if ($request->filled('gate_session_id')) {
            $query->where('gate_session_id', $request->gate_session_id);
        }

        if ($request->filled('printed')) {
            if ($request->printed === 'yes') {
                $query->where('prints_count', '>', 0);
            } elseif ($request->printed === 'no') {
                $query->where(function ($q) {
                    $q->whereNull('prints_count')->orWhere('prints_count', 0);
                });
            }
        } else {
            $query->where(function ($q) {
                $q->whereNull('prints_count')->orWhere('prints_count', 0);
            });
        }

        return $query;
    }

    protected function resolveChunkSize(Request $request): int
    {
        $chunkSize = (int) $request->input('chunk_size', self::DEFAULT_CHUNK_SIZE);

        if ($chunkSize < 20) {
            return 20;
        }

        if ($chunkSize > 1000) {
            return 1000;
        }

        return $chunkSize;
    }

    protected function resolveTemplate(Request $request): PrintTemplate
    {
        $templateId = $request->input('template_id');
        if ($templateId) {
            $template = PrintTemplate::find($templateId);
            if ($template) {
                return $template;
            }
        }

        return PrintTemplate::where('is_default', true)->first()
            ?? PrintTemplate::orderBy('id')->firstOrFail();
    }
}
