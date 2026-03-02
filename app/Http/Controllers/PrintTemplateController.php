<?php

namespace App\Http\Controllers;

use App\Models\PrintTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrintTemplateController extends Controller
{
    public function index()
    {
        $templates = PrintTemplate::orderByDesc('is_default')->orderBy('name')->get();

        return view('print-manager.templates', [
            'templates' => $templates,
            'pageSizes' => PrintTemplate::PAGE_SIZES,
            'orientations' => PrintTemplate::ORIENTATIONS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateTemplate($request);

        $template = PrintTemplate::create($this->payload($validated));

        if (!empty($validated['is_default'])) {
            $this->makeDefault($template);
        }

        return back()->with('status', 'Print template created.');
    }

    public function update(Request $request, PrintTemplate $printTemplate)
    {
        $validated = $this->validateTemplate($request, $printTemplate->id);

        $printTemplate->update($this->payload($validated));

        if (!empty($validated['is_default'])) {
            $this->makeDefault($printTemplate);
        }

        return back()->with('status', 'Print template updated.');
    }

    public function setDefault(PrintTemplate $printTemplate)
    {
        $this->makeDefault($printTemplate);

        return back()->with('status', 'Default print template updated.');
    }

    protected function validateTemplate(Request $request, ?int $templateId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'page_size' => ['required', Rule::in(array_keys(PrintTemplate::PAGE_SIZES))],
            'orientation' => ['required', Rule::in(array_keys(PrintTemplate::ORIENTATIONS))],
            'width_mm' => ['nullable', 'numeric', 'min:40', 'max:500', Rule::requiredIf($request->input('page_size') === 'custom')],
            'height_mm' => ['nullable', 'numeric', 'min:40', 'max:500', Rule::requiredIf($request->input('page_size') === 'custom')],
            'margin_top_mm' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'margin_right_mm' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'margin_bottom_mm' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'margin_left_mm' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    protected function payload(array $validated): array
    {
        $pageSize = $validated['page_size'];

        return [
            'name' => $validated['name'],
            'page_size' => $pageSize,
            'orientation' => $validated['orientation'],
            'width_mm' => $pageSize === 'custom' ? $validated['width_mm'] : null,
            'height_mm' => $pageSize === 'custom' ? $validated['height_mm'] : null,
            'margin_top_mm' => $validated['margin_top_mm'] ?? null,
            'margin_right_mm' => $validated['margin_right_mm'] ?? null,
            'margin_bottom_mm' => $validated['margin_bottom_mm'] ?? null,
            'margin_left_mm' => $validated['margin_left_mm'] ?? null,
            'is_default' => !empty($validated['is_default']),
        ];
    }

    protected function makeDefault(PrintTemplate $printTemplate): void
    {
        PrintTemplate::where('id', '!=', $printTemplate->id)->update(['is_default' => false]);
        $printTemplate->update(['is_default' => true]);
    }
}
