<?php

namespace App\Support\Crm;

/**
 * Indian GST quote maths (FR-6.2). All totals are computed here on the server; any
 * totals sent by the browser are ignored.
 *
 *  - Line discount (₹ on the line or % of the line) then an overall discount (₹ or %)
 *    shared across lines in proportion to their value.
 *  - Seller state == place of supply (buyer billing state) → CGST + SGST (half each);
 *    otherwise IGST (EC-17: billing state decides, not the shipping site).
 *  - Grand total rounded to the nearest rupee with a round-off line.
 */
class QuoteCalculator
{
    /**
     * @param  array<int, array{quantity: int|float, unit_price: float|int|string, gst_rate: float|int|string, discount_type?: ?string, discount_value?: float|int|string|null, floor_price?: float|int|string|null, hsn_sac?: ?string}>  $lines
     * @return array{tax_type: string, lines: array<int, array<string, mixed>>, subtotal: float, discount_total: float, taxable_total: float, cgst_total: float, sgst_total: float, igst_total: float, tax_total: float, round_off: float, grand_total: float, hsn_summary: array<int, array<string, mixed>>, below_floor: bool, zero_price: bool, words: string}
     */
    public static function calculate(array $lines, ?string $discountType, float|int|string|null $discountValue, ?string $sellerStateCode, ?string $buyerStateCode): array
    {
        $taxType = ($sellerStateCode && $buyerStateCode && $sellerStateCode !== $buyerStateCode) ? 'inter' : 'intra';

        // 1. Line totals after line discounts
        $rows = [];
        foreach (array_values($lines) as $i => $line) {
            $qty = max(0, (int) $line['quantity']);
            $price = max(0, round((float) $line['unit_price'], 2));
            $gross = round($qty * $price, 2);
            $lineDiscount = self::discount($gross, $line['discount_type'] ?? null, $line['discount_value'] ?? 0);

            $rows[$i] = $line + [
                'gross' => $gross,
                'line_discount' => $lineDiscount,
                'after_line_discount' => round($gross - $lineDiscount, 2),
            ];
        }

        $subtotal = round(array_sum(array_column($rows, 'after_line_discount')), 2);

        // 2. Overall discount, shared pro-rata (the last line takes the rounding remainder)
        $overall = self::discount($subtotal, $discountType, $discountValue);
        $remaining = $overall;
        $lastIndex = array_key_last($rows);
        foreach ($rows as $i => &$row) {
            $share = $i === $lastIndex
                ? $remaining
                : ($subtotal > 0 ? round($overall * $row['after_line_discount'] / $subtotal, 2) : 0.0);
            $share = min($share, $row['after_line_discount']);
            $remaining = round($remaining - $share, 2);
            $row['overall_share'] = $share;
        }
        unset($row);

        // 3. Taxes per line
        $result = [];
        $hsn = [];
        $belowFloor = false;
        $zeroPrice = false;
        foreach ($rows as $i => $row) {
            $qty = max(0, (int) $row['quantity']);
            $taxable = round($row['after_line_discount'] - $row['overall_share'], 2);
            $rate = round((float) $row['gst_rate'], 2);
            $tax = round($taxable * $rate / 100, 2);
            $cgst = $sgst = $igst = 0.0;
            if ($taxType === 'intra') {
                $cgst = round($tax / 2, 2);
                $sgst = round($tax - $cgst, 2);
            } else {
                $igst = $tax;
            }

            $netUnit = $qty > 0 ? round($taxable / $qty, 2) : 0.0;
            $floor = isset($row['floor_price']) && $row['floor_price'] !== null && $row['floor_price'] !== '' ? (float) $row['floor_price'] : null;
            $isBelowFloor = $floor !== null && $netUnit < $floor;
            $isZero = (float) $row['unit_price'] <= 0 || $taxable <= 0;
            $belowFloor = $belowFloor || $isBelowFloor;
            $zeroPrice = $zeroPrice || $isZero;

            $result[$i] = array_merge($row, [
                'quantity' => $qty,
                'unit_price' => round((float) $row['unit_price'], 2),
                'discount_value' => round((float) ($row['discount_value'] ?? 0), 2),
                'net_unit_price' => $netUnit,
                'taxable_value' => $taxable,
                'gst_rate' => $rate,
                'cgst' => $cgst,
                'sgst' => $sgst,
                'igst' => $igst,
                'line_total' => round($taxable + $cgst + $sgst + $igst, 2),
                'is_below_floor' => $isBelowFloor,
                'is_zero_price' => $isZero,
            ]);

            $key = ($row['hsn_sac'] ?? '') ?: '—';
            $hsnKey = $key.'|'.$rate;
            $hsn[$hsnKey] ??= ['hsn_sac' => $key, 'gst_rate' => $rate, 'taxable_value' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0];
            $hsn[$hsnKey]['taxable_value'] = round($hsn[$hsnKey]['taxable_value'] + $taxable, 2);
            $hsn[$hsnKey]['cgst'] = round($hsn[$hsnKey]['cgst'] + $cgst, 2);
            $hsn[$hsnKey]['sgst'] = round($hsn[$hsnKey]['sgst'] + $sgst, 2);
            $hsn[$hsnKey]['igst'] = round($hsn[$hsnKey]['igst'] + $igst, 2);
        }

        $taxableTotal = round(array_sum(array_column($result, 'taxable_value')), 2);
        $cgstTotal = round(array_sum(array_column($result, 'cgst')), 2);
        $sgstTotal = round(array_sum(array_column($result, 'sgst')), 2);
        $igstTotal = round(array_sum(array_column($result, 'igst')), 2);
        $beforeRound = round($taxableTotal + $cgstTotal + $sgstTotal + $igstTotal, 2);
        $grand = round($beforeRound);

        return [
            'tax_type' => $taxType,
            'lines' => array_values($result),
            'subtotal' => $subtotal,
            'discount_total' => round($overall + array_sum(array_column($rows, 'line_discount')), 2),
            'overall_discount' => $overall,
            'taxable_total' => $taxableTotal,
            'cgst_total' => $cgstTotal,
            'sgst_total' => $sgstTotal,
            'igst_total' => $igstTotal,
            'tax_total' => round($cgstTotal + $sgstTotal + $igstTotal, 2),
            'round_off' => round($grand - $beforeRound, 2),
            'grand_total' => $grand,
            'hsn_summary' => array_values($hsn),
            'below_floor' => $belowFloor,
            'zero_price' => $zeroPrice,
            'words' => India::amountInWords($grand),
        ];
    }

    private static function discount(float $base, ?string $type, float|int|string|null $value): float
    {
        $value = max(0, (float) $value);
        if ($base <= 0 || $value <= 0) {
            return 0.0;
        }

        return match ($type) {
            'percent' => round($base * min($value, 100) / 100, 2),
            'amount' => round(min($value, $base), 2),
            default => 0.0,
        };
    }
}
