<?php

namespace App\Support\Crm;

use Illuminate\Support\Facades\DB;

/**
 * Gap-free sequential numbers that restart every Indian financial year (FR-1.5):
 * Sequence::next('RFQ') → "RFQ-2627-0001".
 */
class Sequence
{
    /**
     * GST document numbers in the SRS format (FR-2P-3.3): Sequence::document('INV') → "INV/26-27/0001".
     * Call inside the transaction that finalises the document so a rollback never burns a number.
     */
    public static function document(string $prefix, ?string $fy = null): string
    {
        $fy ??= India::fyCode();
        $number = self::increment('DOC:'.$prefix, $fy);

        return sprintf('%s/%s-%s/%04d', $prefix, substr($fy, 0, 2), substr($fy, 2, 2), $number);
    }

    public static function next(string $prefix, ?string $fy = null): string
    {
        $fy ??= India::fyCode();

        return sprintf('%s-%s-%04d', $prefix, $fy, self::increment($prefix, $fy));
    }

    private static function increment(string $prefix, string $fy): int
    {

        return DB::transaction(function () use ($prefix, $fy) {
            $row = DB::table('number_sequences')->where(['prefix' => $prefix, 'fy' => $fy])->lockForUpdate()->first();

            if ($row) {
                $number = $row->last_number + 1;
                DB::table('number_sequences')->where('id', $row->id)->update(['last_number' => $number, 'updated_at' => now()]);
            } else {
                $number = 1;
                DB::table('number_sequences')->insert([
                    'prefix' => $prefix, 'fy' => $fy, 'last_number' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $number;
        });
    }
}
