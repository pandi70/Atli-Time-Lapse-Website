<?php

namespace App\Services\Erp;

use App\Models\AuditLog;
use App\Models\Dispatch;
use App\Models\LeadActivity;
use App\Models\SalesOrder;
use App\Models\SerialNumber;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Crm\Sequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-2P-5.2 / 5.3 / EC-18: partial dispatches from a sales order. Serial-tracked SKUs must bind
 * exactly as many in-stock serials as units shipped; each serial's warranty starts on its own
 * dispatch date.
 */
class DispatchService
{
    public function __construct(private StockService $stock, private DocumentBuilder $docs) {}

    /**
     * @param  array<int, int>  $quantities  sales_order_item_id => qty
     * @param  array<int, array<int, string>>  $serials  sales_order_item_id => serials
     */
    public function create(SalesOrder $order, StockLocation $location, array $quantities, array $serials, array $data, User $user): Dispatch
    {
        if ($order->isCancelled()) {
            throw ValidationException::withMessages(['dispatch' => 'This order is cancelled.']);
        }

        $order->load('items.product', 'lead', 'shippingState', 'billingState', 'sellerState', 'distributor');
        $lines = [];
        foreach ($order->items as $item) {
            $qty = (int) ($quantities[$item->id] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            if (! $item->isStockItem()) {
                throw ValidationException::withMessages(["qty.{$item->id}" => "{$item->name} is a service line and is not dispatched from stock."]);
            }
            if ($qty > $item->toDispatch()) {
                throw ValidationException::withMessages(["qty.{$item->id}" => "Only {$item->toDispatch()} × {$item->name} left to dispatch."]);
            }

            $itemSerials = array_values(array_unique(array_map([SerialNumber::class, 'normalize'], array_filter($serials[$item->id] ?? []))));
            if ($item->requires_serial) {
                if (count($itemSerials) !== $qty) {
                    throw ValidationException::withMessages(["serials.{$item->id}" => "Bind exactly {$qty} serial number(s) for {$item->name} (".count($itemSerials).' selected).']);
                }
                $ok = SerialNumber::whereIn('serial', $itemSerials)->where('product_id', $item->product_id)
                    ->where('stock_location_id', $location->id)->where('status', 'in_stock')->count();
                if ($ok !== $qty) {
                    throw ValidationException::withMessages(["serials.{$item->id}" => "Some serials for {$item->name} are not in stock at {$location->name}."]);
                }
            }
            $lines[] = [$item, $qty, $itemSerials];
        }

        if (! $lines) {
            throw ValidationException::withMessages(['dispatch' => 'Enter a quantity for at least one line.']);
        }

        $dispatch = DB::transaction(function () use ($order, $location, $lines, $data, $user) {
            $date = Carbon::parse($data['dispatch_date'] ?? today());
            $dispatch = Dispatch::create([
                'challan_number' => Sequence::document($this->docs->seriesPrefix('DC', $order->distributor)),
                'sales_order_id' => $order->id,
                'stock_location_id' => $location->id,
                'dispatch_date' => $date,
                'courier_name' => $data['courier_name'] ?? null,
                'awb_number' => $data['awb_number'] ?? null,
                'shipping_address' => $order->shipping_address ?: $order->billing_address,
                'notes' => $data['notes'] ?? null,
                'assigned_user_id' => $order->assigned_user_id,
                'distributor_id' => $order->distributor_id,
                'territory_state_id' => $order->territory_state_id,
            ]);

            $snapshotItems = [];
            foreach ($lines as [$item, $qty, $itemSerials]) {
                $this->stock->change($item->product, $location, -$qty);
                $dispatch->items()->create(['sales_order_item_id' => $item->id, 'product_id' => $item->product_id, 'quantity' => $qty]);
                $item->increment('dispatched_qty', $qty);

                if ($itemSerials) {
                    SerialNumber::whereIn('serial', $itemSerials)->update([
                        'status' => 'dispatched',
                        'stock_location_id' => null,
                        'account_id' => $order->account_id,
                        'sales_order_id' => $order->id,
                        'dispatch_id' => $dispatch->id,
                        'distributor_id' => $order->distributor_id,
                        'warranty_start' => $date->toDateString(),
                        'warranty_end' => $date->copy()->addMonthsNoOverflow(max(1, (int) $item->warranty_months))->subDay()->toDateString(),
                    ]);
                }

                StockMovement::create([
                    'type' => 'dispatch', 'product_id' => $item->product_id, 'from_location_id' => $location->id,
                    'quantity' => $qty, 'reference' => $dispatch->challan_number.' / '.$order->so_number,
                    'dispatch_id' => $dispatch->id, 'serials' => $itemSerials ?: null, 'created_by' => $user->id,
                ]);

                $snapshotItems[] = [
                    'sku_code' => $item->sku_code, 'name' => $item->name, 'description' => $item->description, 'hsn_sac' => $item->hsn_sac,
                    'quantity' => $qty, 'serials' => $itemSerials,
                    'pending_after' => $item->quantity - $item->dispatched_qty,
                ];
            }

            $dispatch->forceFill(['snapshot' => [
                'title' => 'DELIVERY CHALLAN',
                'number' => $dispatch->challan_number,
                'meta' => array_filter([
                    'Date' => $date->format('d M Y'),
                    'Sales order' => $order->so_number,
                    'Customer PO' => $order->purchaseOrder?->po_number,
                    'Dispatched from' => $location->name,
                    'Courier' => $dispatch->courier_name,
                    'AWB / LR no.' => $dispatch->awb_number,
                ]),
                'seller' => $this->docs->seller($order->distributor, $order->sellerState),
                'buyer' => $this->docs->buyer($order, $order->lead->contact_name, $order->lead->mobile, $order->lead->email),
                'items' => $snapshotItems,
                'challan' => true,
                'notes' => $dispatch->notes,
                'footer_note' => 'Goods dispatched against the sales order above. Not a tax invoice.',
                'issued_at' => now()->toIso8601String(),
            ]])->save();

            $this->docs->store($dispatch->snapshot, 'challans', $dispatch->fileName());

            LeadActivity::create([
                'lead_id' => $order->lead_id, 'type' => 'system',
                'outcome' => 'Dispatched '.$dispatch->challan_number.' ('.collect($lines)->sum(fn ($l) => $l[1]).' unit(s))',
                'body' => trim(($dispatch->courier_name ?? '').' '.($dispatch->awb_number ?? '')) ?: null,
            ]);
            AuditLog::record('dispatch.created', $dispatch, [], ['order' => $order->so_number, 'location' => $location->code]);

            return $dispatch;
        });

        $order->refreshStatus();

        return $dispatch;
    }
}
