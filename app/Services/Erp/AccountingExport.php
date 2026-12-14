<?php

namespace App\Services\Erp;

use App\Models\Account;
use App\Models\CreditNote;
use App\Models\ExportBatch;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * FR-2P-6: date-range exports for Tally Prime (importable XML) and Zoho Books (CSV import
 * templates), with a duplicate-export safeguard: every exported record is stamped with
 * last_exported_at and re-exporting an overlapping range needs explicit confirmation.
 */
class AccountingExport
{
    public const DATASETS = [
        'tally' => [
            'sales' => 'Sales vouchers (tax invoices)',
            'notes' => 'Credit & debit note vouchers',
            'receipts' => 'Receipt vouchers (payments)',
            'ledgers' => 'Party ledgers (customers with GSTIN / state)',
        ],
        'zoho' => [
            'customers' => 'Customers',
            'invoices' => 'Invoices',
            'credit_notes' => 'Credit notes',
            'payments' => 'Customer payments',
        ],
    ];

    /** GST state code → the two-letter code Zoho Books uses for Place of Supply. */
    public const ZOHO_STATE = [
        '01' => 'JK', '02' => 'HP', '03' => 'PB', '04' => 'CH', '05' => 'UK', '06' => 'HR', '07' => 'DL', '08' => 'RJ', '09' => 'UP',
        '10' => 'BR', '11' => 'SK', '12' => 'AR', '13' => 'NL', '14' => 'MN', '15' => 'MZ', '16' => 'TR', '17' => 'ML', '18' => 'AS',
        '19' => 'WB', '20' => 'JH', '21' => 'OD', '22' => 'CG', '23' => 'MP', '24' => 'GJ', '25' => 'DD', '26' => 'DN', '27' => 'MH',
        '29' => 'KA', '30' => 'GA', '31' => 'LD', '32' => 'KL', '33' => 'TN', '34' => 'PY', '35' => 'AN', '36' => 'TS', '37' => 'AP',
        '38' => 'LA', '97' => 'OT',
    ];

    /** @return Builder<\Illuminate\Database\Eloquent\Model> */
    public function query(string $target, string $dataset, Carbon $from, Carbon $to): Builder
    {
        $range = [$from->toDateString(), $to->toDateString()];

        return match ($dataset) {
            'sales', 'invoices' => Invoice::where('status', 'finalized')->whereDate('invoice_date', '>=', $range[0])->whereDate('invoice_date', '<=', $range[1])->with('items', 'billingState', 'account')->orderBy('invoice_date')->orderBy('id'),
            'notes' => CreditNote::where('status', 'finalized')->whereDate('note_date', '>=', $range[0])->whereDate('note_date', '<=', $range[1])->with('items', 'invoice.billingState')->orderBy('note_date'),
            'credit_notes' => CreditNote::where('status', 'finalized')->where('type', 'credit')->whereDate('note_date', '>=', $range[0])->whereDate('note_date', '<=', $range[1])->with('items', 'invoice.billingState')->orderBy('note_date'),
            'receipts', 'payments' => Payment::whereDate('payment_date', '>=', $range[0])->whereDate('payment_date', '<=', $range[1])->with('invoice', 'account', 'salesOrder')->orderBy('payment_date'),
            'ledgers', 'customers' => Account::whereNull('merged_into_id')
                ->whereHas('invoices', fn ($q) => $q->where('status', 'finalized')->whereDate('invoice_date', '>=', $range[0])->whereDate('invoice_date', '<=', $range[1]))
                ->with('state')->orderBy('name'),
            default => abort(404),
        };
    }

    /** Records in the range that were already exported before (the duplicate-export warning). */
    public function previouslyExported(string $target, string $dataset, Carbon $from, Carbon $to): int
    {
        return $this->query($target, $dataset, $from, $to)->whereNotNull('last_exported_at')->count();
    }

    /** @return array{0: string, 1: string, 2: string, 3: int} [file name, mime, body, record count] */
    public function export(string $target, string $dataset, Carbon $from, Carbon $to, User $user, bool $includePrevious): array
    {
        $records = $this->query($target, $dataset, $from, $to)->get();
        $previous = $records->whereNotNull('last_exported_at')->count();

        $body = $target === 'tally' ? $this->tally($dataset, $records) : $this->zoho($dataset, $records);
        $ext = $target === 'tally' ? 'xml' : 'csv';
        $name = sprintf('%s-%s-%s-to-%s.%s', $target, $dataset, $from->format('Ymd'), $to->format('Ymd'), $ext);

        DB::transaction(function () use ($records, $target, $dataset, $from, $to, $user, $name, $previous) {
            foreach ($records->chunk(200) as $chunk) {
                $chunk->first()::query()->whereKey($chunk->modelKeys())->update(['last_exported_at' => now()]);
            }
            ExportBatch::create([
                'target' => $target, 'dataset' => $dataset, 'from_date' => $from, 'to_date' => $to, 'record_count' => $records->count(),
                'file_name' => $name, 'included_previously_exported' => $previous > 0, 'created_by' => $user->id,
            ]);
        });

        return [$name, $target === 'tally' ? 'application/xml' : 'text/csv', $body, $records->count()];
    }

    // ------------------------------------------------------------------ Tally Prime XML

    private function tally(string $dataset, Collection $records): string
    {
        $cfg = config('erp.tally');
        $messages = $records->map(fn ($r) => match ($dataset) {
            'sales' => $this->tallyInvoice($r, $cfg),
            'notes' => $this->tallyNote($r, $cfg),
            'receipts' => $this->tallyReceipt($r, $cfg),
            'ledgers' => $this->tallyLedger($r, $cfg),
        })->implode("\n");

        $report = $dataset === 'ledgers' ? 'All Masters' : 'Vouchers';
        $company = $cfg['company'] ? '<STATICVARIABLES><SVCURRENTCOMPANY>'.$this->x($cfg['company']).'</SVCURRENTCOMPANY></STATICVARIABLES>' : '';

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ENVELOPE>
 <HEADER><TALLYREQUEST>Import Data</TALLYREQUEST></HEADER>
 <BODY>
  <IMPORTDATA>
   <REQUESTDESC><REPORTNAME>{$report}</REPORTNAME>{$company}</REQUESTDESC>
   <REQUESTDATA>
{$messages}
   </REQUESTDATA>
  </IMPORTDATA>
 </BODY>
</ENVELOPE>
XML;
    }

    private function tallyInvoice(Invoice $inv, array $cfg): string
    {
        $party = $this->party($inv->buyer_name);
        $entries = [$this->entry($party, -(float) $inv->grand_total, true, $inv->invoice_number, 'New Ref')];
        $entries[] = $this->entry($cfg['sales_ledger'], (float) $inv->taxable_total);
        foreach (['cgst_total' => 'cgst_ledger', 'sgst_total' => 'sgst_ledger', 'igst_total' => 'igst_ledger'] as $col => $ledger) {
            if ((float) $inv->{$col} != 0) {
                $entries[] = $this->entry($cfg[$ledger], (float) $inv->{$col});
            }
        }
        if ((float) $inv->round_off != 0) {
            $entries[] = $this->entry($cfg['round_off_ledger'], (float) $inv->round_off);
        }

        return $this->voucher('Sales', $inv->invoice_date, $inv->invoice_number, $party, $inv->buyer_gstin, $inv->billingState?->name,
            'Sales order '.$inv->salesOrder?->so_number, $entries);
    }

    private function tallyNote(CreditNote $note, array $cfg): string
    {
        $inv = $note->invoice;
        $party = $this->party($inv->buyer_name);
        $sign = $note->type === 'credit' ? 1 : -1; // credit note reverses a sale
        $entries = [$this->entry($party, $sign * (float) $note->grand_total, true, $inv->invoice_number, 'Agst Ref')];
        $entries[] = $this->entry($cfg['sales_ledger'], -$sign * (float) $note->taxable_total);
        foreach (['cgst_total' => 'cgst_ledger', 'sgst_total' => 'sgst_ledger', 'igst_total' => 'igst_ledger'] as $col => $ledger) {
            if ((float) $note->{$col} != 0) {
                $entries[] = $this->entry($cfg[$ledger], -$sign * (float) $note->{$col});
            }
        }
        if ((float) $note->round_off != 0) {
            $entries[] = $this->entry($cfg['round_off_ledger'], -$sign * (float) $note->round_off);
        }

        return $this->voucher($note->type === 'credit' ? 'Credit Note' : 'Debit Note', $note->note_date, $note->note_number, $party,
            $inv->buyer_gstin, $inv->billingState?->name, 'Against '.$inv->invoice_number.': '.$note->reason, $entries);
    }

    private function tallyReceipt(Payment $p, array $cfg): string
    {
        $party = $this->party($p->payerName());
        $billRef = $p->invoice?->invoice_number;
        $entries = [
            $this->entry($party, (float) $p->amount, true, $billRef ?? $p->receipt_number, $billRef ? 'Agst Ref' : 'Advance'),
            $this->entry($p->kind === 'tds' ? $cfg['tds_ledger'] : $cfg['bank_ledger'], -(float) $p->amount),
        ];

        return $this->voucher('Receipt', $p->payment_date, $p->receipt_number, $party, null, null,
            trim($p->kindLabel().' '.$p->mode.' '.($p->reference ?? '')), $entries);
    }

    private function tallyLedger(Account $a, array $cfg): string
    {
        $name = $this->x($this->party($a->name));
        $gst = $a->gstin ? 'Regular' : 'Unregistered';
        $address = collect(preg_split('/\r\n|\n/', (string) $a->billing_address))->filter()
            ->map(fn ($l) => '<ADDRESS>'.$this->x($l).'</ADDRESS>')->implode('');

        return <<<XML
    <TALLYMESSAGE xmlns:UDF="TallyUDF">
     <LEDGER NAME="{$name}" ACTION="Create">
      <NAME.LIST><NAME>{$name}</NAME></NAME.LIST>
      <PARENT>{$this->x($cfg['debtors_group'])}</PARENT>
      <ISBILLWISEON>Yes</ISBILLWISEON>
      <ADDRESS.LIST>{$address}</ADDRESS.LIST>
      <COUNTRYNAME>India</COUNTRYNAME>
      <LEDSTATENAME>{$this->x($a->state?->name ?? '')}</LEDSTATENAME>
      <PINCODE>{$this->x($a->pincode ?? '')}</PINCODE>
      <GSTREGISTRATIONTYPE>{$gst}</GSTREGISTRATIONTYPE>
      <PARTYGSTIN>{$this->x($a->gstin ?? '')}</PARTYGSTIN>
     </LEDGER>
    </TALLYMESSAGE>
XML;
    }

    /** Tally sign convention: debit = negative amount with ISDEEMEDPOSITIVE Yes. */
    private function entry(string $ledger, float $amount, bool $isParty = false, ?string $billName = null, ?string $billType = null): string
    {
        $positive = $amount < 0 ? 'Yes' : 'No';
        $amt = number_format($amount, 2, '.', '');
        $bill = $isParty && $billName
            ? "<BILLALLOCATIONS.LIST><NAME>{$this->x($billName)}</NAME><BILLTYPE>{$billType}</BILLTYPE><AMOUNT>{$amt}</AMOUNT></BILLALLOCATIONS.LIST>"
            : '';
        $partyFlag = $isParty ? '<ISPARTYLEDGER>Yes</ISPARTYLEDGER>' : '';

        return "       <ALLLEDGERENTRIES.LIST><LEDGERNAME>{$this->x($ledger)}</LEDGERNAME><ISDEEMEDPOSITIVE>{$positive}</ISDEEMEDPOSITIVE>{$partyFlag}<AMOUNT>{$amt}</AMOUNT>{$bill}</ALLLEDGERENTRIES.LIST>";
    }

    private function voucher(string $type, Carbon $date, string $number, string $party, ?string $gstin, ?string $state, string $narration, array $entries): string
    {
        $d = $date->format('Ymd');
        $e = implode("\n", $entries);
        $gstinTag = $gstin ? "<PARTYGSTIN>{$this->x($gstin)}</PARTYGSTIN>" : '';
        $stateTag = $state ? "<STATENAME>{$this->x($state)}</STATENAME><PLACEOFSUPPLY>{$this->x($state)}</PLACEOFSUPPLY>" : '';

        return <<<XML
    <TALLYMESSAGE xmlns:UDF="TallyUDF">
     <VOUCHER VCHTYPE="{$type}" ACTION="Create" OBJVIEW="Accounting Voucher View">
      <DATE>{$d}</DATE>
      <VOUCHERTYPENAME>{$type}</VOUCHERTYPENAME>
      <VOUCHERNUMBER>{$this->x($number)}</VOUCHERNUMBER>
      <PARTYLEDGERNAME>{$this->x($party)}</PARTYLEDGERNAME>
      {$gstinTag}{$stateTag}
      <PERSISTEDVIEW>Accounting Voucher View</PERSISTEDVIEW>
      <NARRATION>{$this->x($narration)}</NARRATION>
{$e}
     </VOUCHER>
    </TALLYMESSAGE>
XML;
    }

    // ------------------------------------------------------------------ Zoho Books CSV

    private function zoho(string $dataset, Collection $records): string
    {
        [$header, $rows] = match ($dataset) {
            'customers' => [
                ['Display Name', 'Company Name', 'GST Treatment', 'GST Identification Number (GSTIN)', 'Place of Supply', 'Billing Address', 'Billing City', 'Billing State', 'Billing Code', 'Billing Country', 'Payment Terms'],
                $records->map(fn (Account $a) => [
                    $a->name, $a->name, $a->gstin ? 'business_gst' : 'business_none', $a->gstin, self::ZOHO_STATE[$a->state?->gst_code] ?? '',
                    $a->billing_address, $a->city, $a->state?->name, $a->pincode, 'India', $a->creditTermsDays(),
                ]),
            ],
            'invoices' => [
                ['Invoice Number', 'Invoice Date', 'Due Date', 'Customer Name', 'GST Treatment', 'GST Identification Number (GSTIN)', 'Place of Supply',
                    'Is Reverse Charge Applied', 'Item Name', 'Item Desc', 'HSN/SAC', 'Quantity', 'Item Price', 'Item Tax %', 'Is Inclusive Tax', 'Adjustment', 'Invoice Status'],
                $records->flatMap(fn (Invoice $i) => $i->items->map(fn ($l) => [
                    $i->invoice_number, $i->invoice_date->format('Y-m-d'), $i->due_date?->format('Y-m-d'), $i->buyer_name,
                    $i->buyer_gstin ? 'business_gst' : 'business_none', $i->buyer_gstin, self::ZOHO_STATE[$i->billingState?->gst_code] ?? '',
                    $i->reverse_charge ? 'true' : 'false', $l->name, $l->description, $l->hsn_sac, $l->quantity,
                    number_format((float) $l->unit_price, 2, '.', ''), (float) $l->gst_rate, 'false', number_format((float) $i->round_off, 2, '.', ''), 'Sent',
                ])),
            ],
            'credit_notes' => [
                ['Credit Note Number', 'Credit Note Date', 'Customer Name', 'GST Identification Number (GSTIN)', 'Place of Supply', 'Reference#', 'Reason',
                    'Item Name', 'HSN/SAC', 'Quantity', 'Item Price', 'Item Tax %', 'Is Inclusive Tax'],
                $records->flatMap(fn (CreditNote $n) => $n->items->map(fn ($l) => [
                    $n->note_number, $n->note_date->format('Y-m-d'), $n->invoice->buyer_name, $n->invoice->buyer_gstin,
                    self::ZOHO_STATE[$n->invoice->billingState?->gst_code] ?? '', $n->invoice->invoice_number, $n->reason,
                    $l->name, $l->hsn_sac, $l->quantity, number_format((float) $l->unit_price, 2, '.', ''), (float) $l->gst_rate, 'false',
                ])),
            ],
            'payments' => [
                ['Payment Number', 'Date', 'Customer Name', 'Invoice Number', 'Amount', 'Mode', 'Reference Number', 'Description', 'Tax Deducted'],
                $records->map(fn (Payment $p) => [
                    $p->receipt_number, $p->payment_date->format('Y-m-d'), $p->payerName(), $p->invoice?->invoice_number,
                    number_format((float) $p->amount, 2, '.', ''), $p->mode, $p->reference, $p->kindLabel(), $p->kind === 'tds' ? 'true' : 'false',
                ]),
            ],
        };

        $out = fopen('php://temp', 'r+');
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($v) => $this->csvSafe($v), $row), ',', '"', '');
        }
        rewind($out);

        return "\u{FEFF}".stream_get_contents($out);
    }

    /** Guard against spreadsheet formula injection in exported text. */
    private function csvSafe(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) && ! is_numeric($value) ? "'".$value : $value;
    }

    private function party(?string $name): string
    {
        return trim((string) $name) ?: 'Cash Customer';
    }

    private function x(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
