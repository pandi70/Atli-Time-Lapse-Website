<?php

namespace App\Support\Crm;

/**
 * Terms & Conditions governance (FR-6.3, EC-08): T&Cs are compared after normalising
 * HTML and whitespace, so cosmetic edits never raise a Non-Standard flag.
 */
class Terms
{
    public static function defaultTerms(): string
    {
        return implode("\n", [
            '1. Prices are in Indian Rupees (INR) and exclusive of GST unless stated otherwise; GST is charged as shown.',
            '2. Payment: 100% advance along with the purchase order, unless agreed otherwise in writing.',
            '3. Delivery: within 7–10 working days from receipt of PO and payment, subject to stock availability.',
            '4. Freight and transit insurance are extra unless listed as a line item.',
            '5. Warranty: 1 year from the date of invoice against manufacturing defects. Physical damage, water ingress due to improper installation, lightning and power surges are not covered.',
            '6. Installation, site survey and civil / electrical work are not included unless listed as a line item.',
            '7. This quotation is valid until the validity date shown above.',
            '8. All disputes are subject to Chennai jurisdiction.',
        ]);
    }

    /** Strip HTML, decode entities, collapse whitespace on every line, drop blank lines. */
    public static function normalize(?string $terms): string
    {
        $text = (string) $terms;
        $text = preg_replace('/<(br|\/p|\/div|\/li)\b[^>]*>/i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);

        $lines = array_map(fn ($line) => trim(preg_replace('/[ \t]+/u', ' ', $line)), explode("\n", $text));

        return implode("\n", array_values(array_filter($lines, fn ($line) => $line !== '')));
    }

    public static function hash(?string $terms): string
    {
        return hash('sha256', self::normalize($terms));
    }

    /**
     * Line-level diff (LCS) of the standard terms vs the edited terms.
     *
     * @return array<int, array{type: 'same'|'removed'|'added', text: string}>
     */
    public static function diff(?string $original, ?string $edited): array
    {
        $a = explode("\n", self::normalize($original));
        $b = explode("\n", self::normalize($edited));
        $n = count($a);
        $m = count($b);

        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $a[$i] === $b[$j] ? $lcs[$i + 1][$j + 1] + 1 : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $diff = [];
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $diff[] = ['type' => 'same', 'text' => $a[$i]];
                $i++;
                $j++;
            } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $diff[] = ['type' => 'removed', 'text' => $a[$i++]];
            } else {
                $diff[] = ['type' => 'added', 'text' => $b[$j++]];
            }
        }
        while ($i < $n) {
            $diff[] = ['type' => 'removed', 'text' => $a[$i++]];
        }
        while ($j < $m) {
            $diff[] = ['type' => 'added', 'text' => $b[$j++]];
        }

        return array_values(array_filter($diff, fn ($row) => $row['text'] !== ''));
    }
}
