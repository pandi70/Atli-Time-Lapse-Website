<?php

namespace App\Support\Crm;

use App\Models\Pincode;
use App\Models\State;

/**
 * Pincode ⇄ State checks (SRS §6, EC-03). The seeded pincode master is authoritative;
 * when a pincode is not in it, the India Post zone (first two digits) is used instead.
 */
class Geo
{
    /**
     * @return array{pincode: string, found: bool, source: string, city: ?string, district: ?string, state: ?State, states: array<int, State>}|null
     */
    public static function lookup(string $pincode): ?array
    {
        if (! preg_match(India::PINCODE_REGEX, $pincode)) {
            return null;
        }

        $rows = Pincode::with('state')->where('pincode', $pincode)->get();
        if ($rows->isNotEmpty()) {
            $first = $rows->first();
            $states = $rows->pluck('state')->unique('id')->values()->all();

            return [
                'pincode' => $pincode, 'found' => true, 'source' => 'master',
                'city' => $first->city ?: $first->district, 'district' => $first->district,
                'state' => count($states) === 1 ? $states[0] : null, 'states' => $states,
            ];
        }

        $states = array_values(array_filter(array_map(fn ($code) => State::byCode($code), India::statesForPincodePrefix($pincode))));
        if ($states === []) {
            return null;
        }

        return [
            'pincode' => $pincode, 'found' => false, 'source' => 'zone',
            'city' => null, 'district' => null,
            'state' => count($states) === 1 ? $states[0] : null, 'states' => $states,
        ];
    }

    /** Error message when the pincode does not belong to the state, null when they agree. */
    public static function stateMismatch(?string $pincode, ?State $state): ?string
    {
        if (! $pincode || ! $state) {
            return null;
        }

        $match = self::lookup($pincode);
        if (! $match) {
            return "Pincode {$pincode} is not a valid Indian pincode.";
        }

        $ids = array_map(fn (State $s) => $s->id, $match['states']);
        if (in_array($state->id, $ids, true)) {
            return null;
        }

        $expected = implode(' / ', array_map(fn (State $s) => "{$s->name} ({$s->gst_code})", $match['states']));

        return "Pincode {$pincode} belongs to {$expected}, which conflicts with {$state->name} ({$state->gst_code}).";
    }

    /** Error when the GSTIN's first two digits are not the state's GST code. */
    public static function gstinMismatch(?string $gstin, ?State $state): ?string
    {
        $gstin = India::normalizeGstin($gstin);
        if (! $gstin) {
            return null;
        }
        if (! India::isValidGstin($gstin)) {
            return 'GSTIN must be a valid 15-character Indian GSTIN (e.g. 33AABCA1234F1Z5).';
        }
        if ($state && substr($gstin, 0, 2) !== $state->gst_code) {
            return "GSTIN state code ".substr($gstin, 0, 2)." does not match {$state->name} ({$state->gst_code}).";
        }

        return null;
    }
}
