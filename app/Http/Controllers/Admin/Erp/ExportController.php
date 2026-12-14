<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\ExportBatch;
use App\Services\Erp\AccountingExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** FR-2P-6: Tally Prime XML and Zoho Books CSV exports with the duplicate-export safeguard. */
class ExportController extends ErpController
{
    public function index(): View
    {
        return view('admin.erp.exports.index', [
            'datasets' => AccountingExport::DATASETS,
            'batches' => ExportBatch::with('creator')->latest()->limit(30)->get(),
            'tally' => config('erp.tally'),
        ]);
    }

    public function download(Request $request, AccountingExport $export): Response|RedirectResponse
    {
        $data = $request->validate([
            'target' => ['required', Rule::in(array_keys(AccountingExport::DATASETS))],
            'dataset' => ['required', 'string'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'confirm_duplicates' => ['nullable', 'boolean'],
        ]);
        abort_unless(isset(AccountingExport::DATASETS[$data['target']][$data['dataset']]), 422);

        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();

        $total = $export->query($data['target'], $data['dataset'], $from, $to)->count();
        if ($total === 0) {
            return back()->withInput()->with('error', 'Nothing to export for that date range.');
        }

        // FR-2P-6.2: warn before re-exporting records that already went to the accounting system.
        $previous = $export->previouslyExported($data['target'], $data['dataset'], $from, $to);
        if ($previous > 0 && ! $request->boolean('confirm_duplicates')) {
            return back()->withInput()->with('export_warning', [
                'count' => $previous, 'total' => $total,
            ]);
        }

        [$name, $mime, $body] = $export->export($data['target'], $data['dataset'], $from, $to, $request->user(), $previous > 0);

        return response($body, 200, [
            'Content-Type' => $mime.'; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}
