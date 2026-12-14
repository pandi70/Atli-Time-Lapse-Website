<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Http\Controllers\Admin\Crm\AuthorizesCrmRecords;
use App\Http\Controllers\Controller;
use App\Services\Erp\DocumentBuilder;
use Symfony\Component\HttpFoundation\Response;

/** Base for Phase 2 ERP screens: territory checks (EC-19) and PDF responses from frozen snapshots. */
abstract class ErpController extends Controller
{
    use AuthorizesCrmRecords;

    protected function pdfResponse(array $snapshot, string $fileName, bool $draft = false): Response
    {
        $pdf = app(DocumentBuilder::class)->pdf($snapshot, $draft);

        return request()->boolean('download') ? $pdf->download($fileName) : $pdf->stream($fileName);
    }
}
