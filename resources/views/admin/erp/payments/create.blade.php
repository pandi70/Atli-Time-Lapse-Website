@extends('admin.layouts.app')

@section('title', 'Record payment')

@php
    use App\Support\Crm\India;
    use App\Models\Payment;
    $defaultKind = $invoice ? 'final' : 'advance';
    $defaultAmount = $invoice ? $invoice->balance_due : ($proforma ? $proforma->amount_requested : null);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-indian-rupee-sign" class="head-icon" /> Record payment</h1>
            <p class="page-sub">
                @if ($invoice) Against tax invoice <strong>{{ $invoice->invoice_number }}</strong> · balance due {{ India::money($invoice->balance_due) }}
                @elseif ($proforma) Against proforma <strong>{{ $proforma->pi_number }}</strong> · requested {{ India::money($proforma->amount_requested) }}
                @else Advance against sales order <strong>{{ $order->so_number }}</strong> @endif
                · {{ $invoice?->buyer_name ?? $order?->buyer_name }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.erp.payments.store') }}" enctype="multipart/form-data" class="card">
        @csrf
        @if ($invoice)<input type="hidden" name="invoice_id" value="{{ $invoice->id }}">@endif
        @if ($proforma)<input type="hidden" name="proforma_invoice_id" value="{{ $proforma->id }}">@endif
        @if ($order)<input type="hidden" name="sales_order_id" value="{{ $order->id }}">@endif

        <div class="card-body grid gap-4 sm:grid-cols-3">
            <div><label class="form-label">Payment type</label>
                <select name="kind" class="form-control" required>
                    @foreach (Payment::KINDS as $k => $label)<option value="{{ $k }}" @selected(old('kind', $defaultKind) === $k)>{{ $label }}</option>@endforeach
                </select></div>
            <div><label class="form-label">Amount (₹)</label><input type="number" name="amount" step="0.01" min="0.01" class="form-control" required value="{{ old('amount', $defaultAmount) }}">
                @error('amount')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div><label class="form-label">Date received</label><input type="date" name="payment_date" class="form-control" required max="{{ today()->toDateString() }}" value="{{ old('payment_date', today()->toDateString()) }}">
                @error('payment_date')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div><label class="form-label">Mode</label>
                <select name="mode" class="form-control">
                    @foreach (config('erp.payment_modes') as $k => $label)<option value="{{ $k }}" @selected(old('mode', 'NEFT') === $k)>{{ $label }}</option>@endforeach
                </select>
                @error('mode')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div><label class="form-label">UTR / cheque / reference no.</label><input type="text" name="reference" maxlength="80" class="form-control" value="{{ old('reference') }}">
                @error('reference')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div><label class="form-label">Proof (optional)</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                @error('attachment')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-3"><label class="form-label">Notes</label><input type="text" name="notes" maxlength="1000" class="form-control" value="{{ old('notes') }}"></div>
        </div>
        <div class="card-body">
            @error('invoice_id')<p class="text-red-600 small">{{ $message }}</p>@enderror
            <p class="help">For TDS deducted by the customer choose “TDS deducted”: it settles that part of the invoice without a bank entry.</p>
            <button class="btn btn-primary"><x-admin.icon name="check" /> Save receipt</button>
            <a href="{{ url()->previous() }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
