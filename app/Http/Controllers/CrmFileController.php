<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Short-lived signed download links for pamphlets sent as links (EC-06, SRS §8.2).
 */
class CrmFileController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $disk = $request->query('disk');
        abort_unless(in_array($disk, ['public', config('crm.disk')], true), 404);

        try {
            $path = decrypt($request->query('path'));
        } catch (\Throwable) {
            abort(404);
        }
        abort_unless(is_string($path) && str_ends_with(strtolower($path), '.pdf') && Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, basename((string) $request->query('name', 'brochure.pdf')));
    }
}
