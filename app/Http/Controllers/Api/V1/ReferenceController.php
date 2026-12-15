<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Crm\Geo;
use Illuminate\Http\JsonResponse;

/**
 * Appendix A.3 public reference endpoints used by the website forms.
 */
class ReferenceController extends Controller
{
    public function pincode(string $pincode): JsonResponse
    {
        $match = Geo::lookup($pincode);
        if (! $match) {
            return response()->json(['status' => 'not_found', 'message' => 'Not a valid Indian pincode.'], 404);
        }

        return response()->json([
            'pincode' => $match['pincode'],
            'city' => $match['city'],
            'district' => $match['district'],
            'state_name' => $match['state']?->name,
            'state_code' => $match['state']?->gst_code,
            'state_id' => $match['state']?->id,
            // When the pincode master has no exact entry, the India Post zone may span states.
            'possible_states' => array_map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'state_code' => $s->gst_code], $match['states']),
            'source' => $match['source'],
        ]);
    }

    public function products(): JsonResponse
    {
        return response()->json([
            'data' => Product::where('is_active', true)->orderBy('sort_order')->get()->map(fn (Product $p) => [
                'sku_code' => $p->sku ?: $p->name,
                'name' => $p->name,
                'category' => $p->crm_type,
            ]),
        ]);
    }
}
