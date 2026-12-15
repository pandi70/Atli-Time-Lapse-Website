<?php

namespace App\Support\Crm;

use App\Models\State;
use Illuminate\Support\Facades\DB;

/**
 * Loads the India Post "All India Pincode Directory" CSV (data.gov.in) into the pincode
 * master. Recognised headers (case-insensitive): pincode, officename|office_name,
 * district|districtname, statename|state_name|state, and optionally city|taluk|divisionname.
 */
class PincodeImporter
{
    /** @return array{imported: int, skipped: int} */
    public static function import(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new \RuntimeException('Cannot open the pincode file.');
        }

        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), fgetcsv($handle) ?: []);
        $col = fn (array $names) => collect($names)->map(fn ($n) => array_search($n, $header, true))->first(fn ($i) => $i !== false);
        $iPin = $col(['pincode', 'pin_code', 'pin']);
        $iOffice = $col(['officename', 'office_name', 'office']);
        $iDistrict = $col(['district', 'districtname', 'district_name']);
        $iState = $col(['statename', 'state_name', 'state']);
        $iCity = $col(['city', 'taluk', 'divisionname', 'division_name']);

        if ($iPin === null || $iState === null) {
            fclose($handle);
            throw new \RuntimeException('The CSV needs at least "pincode" and "statename" columns.');
        }

        $states = State::all()->mapWithKeys(fn ($s) => [self::key($s->name) => $s->id])->all();
        $aliases = [
            'jammuandkashmir' => 'jammuandkashmir', 'jammukashmir' => 'jammuandkashmir', 'orissa' => 'odisha',
            'pondicherry' => 'puducherry', 'andamanandnicobar' => 'andamanandnicobarislands', 'andamannicobarislands' => 'andamanandnicobarislands',
            'chattisgarh' => 'chhattisgarh',
            'uttaranchal' => 'uttarakhand', 'nctofdelhi' => 'delhi', 'newdelhi' => 'delhi',
        ];
        $dnh = collect($states)->keys()->first(fn ($k) => str_starts_with($k, 'dadra'));

        $imported = $skipped = 0;
        $batch = [];
        while (($row = fgetcsv($handle)) !== false) {
            $pin = trim((string) ($row[$iPin] ?? ''));
            $stateKey = self::key((string) ($row[$iState] ?? ''));
            $stateKey = $aliases[$stateKey] ?? $stateKey;
            // Dadra & Nagar Haveli and Daman & Diu merged in 2020; old files list them separately.
            if (str_starts_with($stateKey, 'dadra') || str_starts_with($stateKey, 'daman') || str_starts_with($stateKey, 'thedadra')) {
                $stateKey = $dnh;
            }
            $stateId = $states[$stateKey] ?? null;

            if (! preg_match(India::PINCODE_REGEX, $pin) || ! $stateId) {
                $skipped++;
                continue;
            }

            $district = $iDistrict !== null ? self::title($row[$iDistrict] ?? '') : null;
            $batch[] = [
                'pincode' => $pin,
                'office_name' => $iOffice !== null ? mb_substr(self::title($row[$iOffice] ?? ''), 0, 120) : null,
                'district' => $district,
                'city' => $iCity !== null ? (self::title($row[$iCity] ?? '') ?: $district) : $district,
                'state_id' => $stateId,
            ];

            if (count($batch) >= 500) {
                $imported += self::flush($batch);
                $batch = [];
            }
        }
        $imported += self::flush($batch);
        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private static function flush(array $batch): int
    {
        if ($batch === []) {
            return 0;
        }
        DB::table('pincodes')->upsert($batch, ['pincode', 'office_name'], ['district', 'city', 'state_id']);

        return count($batch);
    }

    private static function key(string $name): string
    {
        return preg_replace('/[^a-z]/', '', str_replace('&', 'and', strtolower($name)));
    }

    private static function title(string $value): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value));

        return $value === '' || strtoupper($value) === 'NA' ? '' : mb_convert_case(mb_strtolower($value), MB_CASE_TITLE);
    }
}
