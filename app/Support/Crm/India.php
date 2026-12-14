<?php

namespace App\Support\Crm;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * India-specific reference data and validation (SRS §6).
 */
class India
{
    /** GSTIN: 2-digit state code, 10-char PAN, entity number, 'Z', check character. */
    public const GSTIN_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    public const PINCODE_REGEX = '/^[1-9][0-9]{5}$/';

    /**
     * States & Union Territories with their 2-digit GST state codes.
     *
     * @return array<string, array{0: string, 1: bool}> code => [name, is union territory]
     */
    public static function states(): array
    {
        return [
            '01' => ['Jammu and Kashmir', true],
            '02' => ['Himachal Pradesh', false],
            '03' => ['Punjab', false],
            '04' => ['Chandigarh', true],
            '05' => ['Uttarakhand', false],
            '06' => ['Haryana', false],
            '07' => ['Delhi', true],
            '08' => ['Rajasthan', false],
            '09' => ['Uttar Pradesh', false],
            '10' => ['Bihar', false],
            '11' => ['Sikkim', false],
            '12' => ['Arunachal Pradesh', false],
            '13' => ['Nagaland', false],
            '14' => ['Manipur', false],
            '15' => ['Mizoram', false],
            '16' => ['Tripura', false],
            '17' => ['Meghalaya', false],
            '18' => ['Assam', false],
            '19' => ['West Bengal', false],
            '20' => ['Jharkhand', false],
            '21' => ['Odisha', false],
            '22' => ['Chhattisgarh', false],
            '23' => ['Madhya Pradesh', false],
            '24' => ['Gujarat', false],
            '26' => ['Dadra and Nagar Haveli and Daman and Diu', true],
            '27' => ['Maharashtra', false],
            '29' => ['Karnataka', false],
            '30' => ['Goa', false],
            '31' => ['Lakshadweep', true],
            '32' => ['Kerala', false],
            '33' => ['Tamil Nadu', false],
            '34' => ['Puducherry', true],
            '35' => ['Andaman and Nicobar Islands', true],
            '36' => ['Telangana', false],
            '37' => ['Andhra Pradesh', false],
            '38' => ['Ladakh', true],
        ];
    }

    /**
     * States a pincode can belong to, from its first two digits (India Post sorting zones).
     * Used when the pincode is not in the seeded pincode master. Zones that straddle a
     * border list every state they cover, so this check never rejects a valid pincode.
     *
     * @return array<int, string> GST state codes
     */
    public static function statesForPincodePrefix(string $pincode): array
    {
        $prefix = (int) substr($pincode, 0, 2);

        return match (true) {
            $prefix === 11 => ['07'],
            $prefix >= 12 && $prefix <= 13 => ['06', '03'],
            $prefix >= 14 && $prefix <= 16 => ['03', '04', '06'],
            $prefix === 17 => ['02'],
            $prefix >= 18 && $prefix <= 19 => ['01', '38'],
            $prefix >= 20 && $prefix <= 28 => ['09', '05'],
            $prefix >= 30 && $prefix <= 34 => ['08'],
            $prefix >= 36 && $prefix <= 39 => ['24', '26'],
            $prefix >= 40 && $prefix <= 44 => ['27', '30'],
            $prefix >= 45 && $prefix <= 48 => ['23'],
            $prefix === 49 => ['22'],
            $prefix >= 50 && $prefix <= 53 => ['36', '37', '34'],
            $prefix >= 56 && $prefix <= 59 => ['29'],
            $prefix >= 60 && $prefix <= 64 => ['33', '34'],
            $prefix >= 67 && $prefix <= 69 => ['32', '31', '34'],
            $prefix >= 70 && $prefix <= 74 => ['19', '11', '35'],
            $prefix >= 75 && $prefix <= 77 => ['21'],
            $prefix === 78 => ['18'],
            $prefix === 79 => ['12', '17', '14', '15', '13', '16', '18'],
            $prefix >= 80 && $prefix <= 85 => ['10', '20'],
            default => [],
        };
    }

    /**
     * Normalise an Indian mobile: strip +91 / 91 / leading 0, spaces, hyphens.
     * Returns the 10-digit number, or null when it is not a valid Indian mobile.
     */
    public static function normalizeMobile(?string $mobile): ?string
    {
        if ($mobile === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $mobile);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[6-9][0-9]{9}$/', $digits) ? $digits : null;
    }

    public static function normalizeEmail(?string $email): ?string
    {
        return $email === null ? null : mb_strtolower(trim($email));
    }

    public static function normalizeGstin(?string $gstin): ?string
    {
        $gstin = strtoupper(preg_replace('/\s+/', '', (string) $gstin));

        return $gstin === '' ? null : $gstin;
    }

    public static function isValidGstin(string $gstin): bool
    {
        return (bool) preg_match(self::GSTIN_REGEX, $gstin);
    }

    /** Company name key for de-duplication: lower-case, no punctuation or legal suffixes. */
    public static function normalizeCompany(?string $name): string
    {
        $name = mb_strtolower((string) $name);
        $name = preg_replace('/[^\pL\pN ]+/u', ' ', $name);
        $name = preg_replace('/\b(private|pvt|limited|ltd|llp|inc|co|company|the|india)\b/u', ' ', $name);

        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /**
     * Indian financial year code (April–March): 13 Dec 2026 → "2627".
     */
    public static function fyCode(?CarbonInterface $date = null): string
    {
        $date = ($date ?? Carbon::now())->copy()->setTimezone(config('crm.display_timezone'));
        $start = $date->month >= 4 ? $date->year : $date->year - 1;

        return substr((string) $start, -2).substr((string) ($start + 1), -2);
    }

    /** 125000.5 → "₹1,25,000.50" (Indian digit grouping, always 2 decimals). */
    public static function money(float|int|string|null $amount): string
    {
        $amount = round((float) $amount, 2);
        $negative = $amount < 0;
        [$whole, $paise] = explode('.', number_format(abs($amount), 2, '.', ''));

        if (strlen($whole) > 3) {
            $head = substr($whole, 0, -3);
            $whole = preg_replace('/\B(?=(\d{2})+$)/', ',', $head).','.substr($whole, -3);
        }

        return ($negative ? '-' : '').'₹'.$whole.'.'.$paise;
    }

    /** 125000.50 → "Rupees One Lakh Twenty Five Thousand and Fifty Paise Only". */
    public static function amountInWords(float $amount): string
    {
        $amount = round(abs($amount), 2);
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);

        $words = 'Rupees '.($rupees === 0 ? 'Zero' : self::numberToWords($rupees));
        if ($paise > 0) {
            $words .= ' and '.self::numberToWords($paise).' Paise';
        }

        return $words.' Only';
    }

    private static function numberToWords(int $n): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
            'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $twoDigits = fn (int $x) => $x < 20 ? $ones[$x] : trim($tens[intdiv($x, 10)].' '.$ones[$x % 10]);

        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$size, $label]) {
            if ($n >= $size) {
                $count = intdiv($n, $size);
                $parts[] = ($size === 10000000 ? self::numberToWords($count) : $twoDigits($count)).' '.$label;
                $n %= $size;
            }
        }
        if ($n > 0) {
            $parts[] = $twoDigits($n);
        }

        return implode(' ', $parts);
    }

    /** Format a UTC timestamp for display in IST. */
    public static function ist(?CarbonInterface $date, string $format = 'd M Y, h:i A'): string
    {
        return $date ? $date->copy()->setTimezone(config('crm.display_timezone'))->format($format) : '—';
    }

    /** "4h 15m", "2d 3h", "35m". */
    public static function duration(int $minutes): string
    {
        $minutes = abs($minutes);
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        if ($days > 0) {
            return $days.'d'.($hours ? ' '.$hours.'h' : '');
        }

        return $hours > 0 ? $hours.'h '.$mins.'m' : $mins.'m';
    }
}
