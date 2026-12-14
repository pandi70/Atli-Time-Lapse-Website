<?php

namespace App\Services\Erp;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\StockLevel;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Multi-location stock (FR-2P-5.1): Stock-In (with batch serial upload), Transfers
 * (Central → Distributor), Dispatch stock-out and Admin-only Adjustments.
 */
class StockService
{
    /** Parse serials from a textarea or CSV upload: one per line / comma, first CSV column, header row ignored. */
    public static function parseSerials(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }

        $headers = ['serial', 'serialnumber', 'serial_number', 'serialno', 'sn'];
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $text), fn ($l) => trim($l) !== ''));
        // A CSV file with a header row ("Serial, Model, …"): take the first column only.
        // Otherwise (pasted list) every comma/semicolon-separated value is a serial.
        $csv = $lines && in_array(strtolower(SerialNumber::normalize((string) (str_getcsv($lines[0])[0] ?? ''))), $headers, true);

        $serials = [];
        foreach ($lines as $line) {
            $cells = $csv ? array_slice(str_getcsv($line), 0, 1) : preg_split('/[,;\t]/', $line);
            foreach ($cells as $cell) {
                $cell = SerialNumber::normalize((string) $cell);
                if ($cell !== '' && ! in_array(strtolower($cell), $headers, true)) {
                    $serials[] = $cell;
                }
            }
        }

        return array_values(array_unique($serials));
    }

    public function stockIn(Product $product, StockLocation $location, int $quantity, array $serials, ?string $reference, ?string $notes, User $user): StockMovement
    {
        $serials = array_values(array_unique(array_map([SerialNumber::class, 'normalize'], $serials)));
        $this->assertSerialCount($product, $quantity, $serials);

        if ($serials && ($dupes = SerialNumber::whereIn('serial', $serials)->pluck('serial'))->isNotEmpty()) {
            throw ValidationException::withMessages(['serials' => 'Already registered: '.$dupes->take(10)->implode(', ').($dupes->count() > 10 ? '…' : '')]);
        }

        return DB::transaction(function () use ($product, $location, $quantity, $serials, $reference, $notes, $user) {
            $this->change($product, $location, $quantity);
            foreach ($serials as $serial) {
                SerialNumber::create([
                    'product_id' => $product->id, 'serial' => $serial, 'status' => 'in_stock', 'stock_location_id' => $location->id,
                    'inward_date' => today(), 'inward_reference' => $reference, 'distributor_id' => $location->distributor_id,
                ]);
            }

            return StockMovement::create([
                'type' => 'in', 'product_id' => $product->id, 'to_location_id' => $location->id, 'quantity' => $quantity,
                'reference' => $reference, 'serials' => $serials ?: null, 'notes' => $notes, 'created_by' => $user->id,
            ]);
        });
    }

    public function transfer(Product $product, StockLocation $from, StockLocation $to, int $quantity, array $serials, ?string $reference, User $user): StockMovement
    {
        if ($from->is($to)) {
            throw ValidationException::withMessages(['to_location_id' => 'Choose a different destination.']);
        }
        $serials = array_values(array_unique(array_map([SerialNumber::class, 'normalize'], $serials)));
        $this->assertSerialCount($product, $quantity, $serials);
        $this->assertSerialsAt($product, $from, $serials);

        return DB::transaction(function () use ($product, $from, $to, $quantity, $serials, $reference, $user) {
            $this->change($product, $from, -$quantity);
            $this->change($product, $to, $quantity);
            if ($serials) {
                SerialNumber::whereIn('serial', $serials)->update(['stock_location_id' => $to->id, 'distributor_id' => $to->distributor_id]);
            }

            return StockMovement::create([
                'type' => 'transfer', 'product_id' => $product->id, 'from_location_id' => $from->id, 'to_location_id' => $to->id,
                'quantity' => $quantity, 'reference' => $reference, 'serials' => $serials ?: null, 'created_by' => $user->id,
            ]);
        });
    }

    /** Admin-only correction (count difference, damage, write-off). Positive or negative. */
    public function adjust(Product $product, StockLocation $location, int $delta, array $serials, string $reason, User $user): StockMovement
    {
        if ($delta === 0) {
            throw ValidationException::withMessages(['quantity' => 'Enter a non-zero adjustment.']);
        }
        $serials = array_values(array_unique(array_map([SerialNumber::class, 'normalize'], $serials)));
        $this->assertSerialCount($product, abs($delta), $serials);
        if ($delta < 0) {
            $this->assertSerialsAt($product, $location, $serials);
        } elseif ($serials && ($dupes = SerialNumber::whereIn('serial', $serials)->pluck('serial'))->isNotEmpty()) {
            throw ValidationException::withMessages(['serials' => 'Already registered: '.$dupes->implode(', ')]);
        }

        return DB::transaction(function () use ($product, $location, $delta, $serials, $reason, $user) {
            $this->change($product, $location, $delta);
            foreach ($serials as $serial) {
                if ($delta > 0) {
                    SerialNumber::create([
                        'product_id' => $product->id, 'serial' => $serial, 'status' => 'in_stock', 'stock_location_id' => $location->id,
                        'inward_date' => today(), 'inward_reference' => 'Adjustment', 'distributor_id' => $location->distributor_id,
                    ]);
                } else {
                    SerialNumber::where('serial', $serial)->update(['status' => 'scrapped', 'stock_location_id' => null]);
                }
            }

            $movement = StockMovement::create([
                'type' => 'adjustment', 'product_id' => $product->id,
                'from_location_id' => $delta < 0 ? $location->id : null, 'to_location_id' => $delta > 0 ? $location->id : null,
                'quantity' => $delta, 'serials' => $serials ?: null, 'notes' => $reason, 'created_by' => $user->id,
            ]);
            AuditLog::record('stock.adjusted', $movement, [], ['product' => $product->name, 'location' => $location->code, 'delta' => $delta], $reason);

            return $movement;
        });
    }

    /** Move stock in or out of a location, refusing to go below zero. */
    public function change(Product $product, StockLocation $location, int $delta): StockLevel
    {
        $level = StockLevel::where(['product_id' => $product->id, 'stock_location_id' => $location->id])->lockForUpdate()->first()
            ?? StockLevel::create(['product_id' => $product->id, 'stock_location_id' => $location->id, 'quantity' => 0]);

        if ($level->quantity + $delta < 0) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$level->quantity} × {$product->name} in stock at {$location->name}.",
            ]);
        }

        $level->increment('quantity', $delta);

        return $level;
    }

    public function available(int $productId, int $locationId): int
    {
        return (int) StockLevel::where(['product_id' => $productId, 'stock_location_id' => $locationId])->value('quantity');
    }

    private function assertSerialCount(Product $product, int $quantity, array $serials): void
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
        }
        if ($product->requires_serial && count($serials) !== $quantity) {
            throw ValidationException::withMessages([
                'serials' => "{$product->name} is serial-tracked: enter exactly {$quantity} serial number(s) (".count($serials).' given).',
            ]);
        }
        if (! $product->requires_serial && $serials) {
            throw ValidationException::withMessages(['serials' => "{$product->name} is not serial-tracked. Leave serial numbers empty."]);
        }
    }

    private function assertSerialsAt(Product $product, StockLocation $location, array $serials): void
    {
        if (! $serials) {
            return;
        }
        $found = SerialNumber::whereIn('serial', $serials)->where('product_id', $product->id)
            ->where('stock_location_id', $location->id)->where('status', 'in_stock')->pluck('serial')->all();
        if ($missing = array_diff($serials, $found)) {
            throw ValidationException::withMessages(['serials' => 'Not in stock at '.$location->name.': '.implode(', ', array_slice($missing, 0, 10))]);
        }
    }
}
