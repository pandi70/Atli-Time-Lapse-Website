<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CrmSetting;
use App\Services\Crm\LeadIntake;
use App\Support\Crm\LeadRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * POST /api/v1/leads/ingest (FR-1.1, Appendix A).
 */
class LeadIngestController extends Controller
{
    public function __invoke(Request $request, LeadIntake $intake): JsonResponse
    {
        try {
            $data = LeadRules::validate($request->json()->all(), 'api');
        } catch (ValidationException $e) {
            return response()->json(['status' => 'validation_error', 'errors' => $e->errors()], 422);
        }

        $key = $request->header('Idempotency-Key');
        $data['idempotency_key'] = $key ? substr(preg_replace('/[^A-Za-z0-9\-]/', '', $key), 0, 64) : null;

        ['lead' => $lead, 'duplicate' => $duplicate] = $intake->ingest($data);

        if ($duplicate) {
            return response()->json([
                'status' => 'duplicate_suppressed',
                'lead_ref' => $lead->reference,
                'message' => 'Your request was already received.',
            ], 200);
        }

        return response()->json([
            'status' => 'success',
            'lead_ref' => $lead->reference,
            'sla_promised_hours' => CrmSetting::current()->quote_sla_hours,
            'message' => "Thank you. Your quote request {$lead->reference} has been received.",
        ], 201);
    }
}
