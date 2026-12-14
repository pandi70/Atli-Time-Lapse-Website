@extends('admin.layouts.app')

@section('title', 'Accounting Export')

@php $warn = session('export_warning'); @endphp

@section('content')
    <x-admin.index-header icon="fa-file-export" title="Accounting export" subtitle="Tally Prime (importable XML) and Zoho Books (CSV import templates) for a date range." />

    @if ($warn)
        <div class="crm-alert amber"><x-admin.icon name="exclamation-triangle" />
            <div class="grow"><strong>{{ $warn['count'] }} of {{ $warn['total'] }}</strong> records in this range were already exported. Importing them again will create duplicate entries in your books.
                Narrow the date range, or tick “Include previously exported records” to export anyway.</div></div>
    @endif

    <div class="grid-2">
        @foreach ($datasets as $target => $sets)
            <form method="POST" action="{{ route('admin.erp.exports.download') }}" class="card">
                @csrf
                <input type="hidden" name="target" value="{{ $target }}">
                <div class="card-header"><h2><x-admin.icon name="{{ $target === 'tally' ? 'fa-file-code' : 'fa-file-csv' }}" /> {{ $target === 'tally' ? 'Tally Prime (XML)' : 'Zoho Books (CSV)' }}</h2></div>
                <div class="card-body space-y-3">
                    <div><label class="form-label">What to export</label>
                        <select name="dataset" class="form-control">@foreach ($sets as $k => $l)<option value="{{ $k }}" @selected(old('target') === $target && old('dataset') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="grid-2">
                        <div><label class="form-label">From</label><input type="date" name="from" class="form-control" required value="{{ old('target') === $target ? old('from') : now()->startOfMonth()->toDateString() }}"></div>
                        <div><label class="form-label">To</label><input type="date" name="to" class="form-control" required value="{{ old('target') === $target ? old('to') : today()->toDateString() }}"></div>
                    </div>
                    <label class="small"><input type="checkbox" name="confirm_duplicates" value="1" @checked($warn && old('target') === $target)> Include previously exported records</label>
                    @if ($target === 'tally')
                        <p class="help">Ledgers used: {{ $tally['sales_ledger'] }}, {{ $tally['cgst_ledger'] }}, {{ $tally['sgst_ledger'] }}, {{ $tally['igst_ledger'] }}, {{ $tally['round_off_ledger'] }}, {{ $tally['bank_ledger'] }}.
                            They must exist in Tally (change them with the TALLY_* settings in .env). Import party ledgers first.</p>
                    @else
                        <p class="help">Import customers first, then invoices, credit notes and payments, using Zoho Books → Import.</p>
                    @endif
                    <button class="btn btn-primary"><x-admin.icon name="arrow-down-tray" /> Export</button>
                </div>
            </form>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h2><x-admin.icon name="clock" /> Recent exports</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>When</th><th>Target</th><th>Dataset</th><th>Range</th><th class="num">Records</th><th>File</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($batches as $b)
                        <tr>
                            <td>{{ \App\Support\Crm\India::ist($b->created_at) }}</td>
                            <td>{{ ucfirst($b->target) }}</td>
                            <td>{{ $datasets[$b->target][$b->dataset] ?? $b->dataset }}@if ($b->included_previously_exported) <span class="badge badge-yellow">re-export</span>@endif</td>
                            <td>{{ $b->from_date->format('d M Y') }} → {{ $b->to_date->format('d M Y') }}</td>
                            <td class="num">{{ $b->record_count }}</td>
                            <td class="small">{{ $b->file_name }}</td>
                            <td>{{ $b->creator?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty small">No exports yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
