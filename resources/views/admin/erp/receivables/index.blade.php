@extends('admin.layouts.app')

@section('title', 'Receivables Aging')

@section('content')
    <x-admin.index-header icon="fa-hourglass-half" title="Receivables aging" subtitle="Unpaid balances on finalised tax invoices, by days since the invoice date.">
        <a href="{{ route('admin.erp.receivables.index', ['export' => 'csv']) }}" class="btn btn-light"><x-admin.icon name="arrow-down-tray" /> CSV</a>
    </x-admin.index-header>

    <div class="kpi-grid">
        <div class="kpi"><span class="stat-icon" style="background:#dbeafe;color:#2563eb"><x-admin.icon name="fa-indian-rupee-sign" /></span><div><strong>{{ $money($total) }}</strong><span>Total outstanding</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#fee2e2;color:#dc2626"><x-admin.icon name="exclamation-triangle" /></span><div><strong>{{ $money($overdueTotal) }}</strong><span>Past due date</span></div></div>
        @foreach ($buckets as $label => $amount)
            <div class="kpi"><span class="stat-icon" style="background:#f5f5f4;color:#57534e"><x-admin.icon name="clock" /></span><div><strong>{{ $money($amount) }}</strong><span>{{ $label }} days</span></div></div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h2><x-admin.icon name="user-group" /> By customer</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Customer</th><th class="num">Invoices</th>@foreach (array_keys($buckets) as $label)<th class="num">{{ $label }}</th>@endforeach<th class="num">Total</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>@if ($row['account_id'])<a class="link" href="{{ route('admin.crm.accounts.show', $row['account_id']) }}">{{ $row['name'] }}</a>@else{{ $row['name'] }}@endif
                                @if ($row['overdue'])<span class="badge badge-red">{{ $row['overdue'] }} overdue</span>@endif
                                <div class="muted small">{{ $row['gstin'] }}</div></td>
                            <td class="num">{{ $row['invoices'] }}</td>
                            @foreach ($row['buckets'] as $label => $amount)<td class="num {{ $amount > 0 && $label !== array_key_first($buckets) ? 'text-red-600' : '' }}">{{ $amount > 0 ? $money($amount) : '—' }}</td>@endforeach
                            <td class="num"><strong>{{ $money($row['total']) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($buckets) + 3 }}"><div class="empty"><x-admin.icon name="check-circle" />Nothing outstanding.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2><x-admin.icon name="fa-file-invoice-dollar" /> Open invoices</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Invoice</th><th>Date</th><th>Due</th><th>Customer</th><th class="num">Days</th><th>Status</th><th class="num">Total</th><th class="num">Balance</th></tr></thead>
                <tbody>
                    @foreach ($open as $inv)
                        <tr>
                            <td><a class="link" href="{{ route('admin.erp.invoices.show', $inv) }}">{{ $inv->invoice_number }}</a></td>
                            <td>{{ $inv->invoice_date->format('d M Y') }}</td>
                            <td>{{ $inv->due_date?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $inv->buyer_name }}</td>
                            <td class="num">{{ $inv->daysOutstanding() }}</td>
                            <td><span class="badge {{ $inv->paymentColor() }}">{{ $inv->paymentLabel() }}</span></td>
                            <td class="num">{{ $money($inv->grand_total) }}</td>
                            <td class="num">{{ $money($inv->balance_due) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
