@extends('admin.layouts.app')

@section('title', 'CRM Dashboard')

@php
    use App\Support\Crm\India;
    use App\Support\Crm\Priority;
@endphp

@section('content')
    <x-admin.index-header icon="funnel" title="CRM Dashboard"
        subtitle="Lead-to-PO pipeline. Times are shown in IST; red means an SLA has been breached.">
        @can('leads.create')
            <a href="{{ route('admin.crm.leads.create') }}" class="btn btn-primary"><x-admin.icon name="plus" /> New Lead</a>
        @endcan
    </x-admin.index-header>

    {{-- FR-8.1 KPI strip --}}
    <div class="kpi-grid">
        <a class="kpi" href="{{ route('admin.crm.leads.index') }}">
            <span class="stat-icon" style="background:#dbeafe;color:#2563eb"><x-admin.icon name="clipboard" /></span>
            <div><strong>{{ number_format($kpi['active']) }}</strong><span>Total active leads</span></div>
        </a>
        <a class="kpi" href="{{ route('admin.crm.leads.index', ['sla' => $kpi['pendingBreached'] ? 'breached' : null]) }}">
            <span class="stat-icon" style="background:#fee2e2;color:#dc2626"><x-admin.icon name="clock" /></span>
            <div>
                <strong>{{ $kpi['pending'] }}
                    @if ($kpi['pendingBreached'])<small class="badge badge-red">{{ $kpi['pendingBreached'] }} breached</small>@endif
                </strong>
                <span>Pending quotes</span>
            </div>
        </a>
        <div class="kpi">
            <span class="stat-icon" style="background:#dcfce7;color:#16a34a"><x-admin.icon name="currency-rupee" /></span>
            <div><strong>{{ India::money($kpi['pipelineValue']) }}</strong><span>Active pipeline value</span></div>
        </div>
        <div class="kpi">
            <span class="stat-icon" style="background:#cffafe;color:#0891b2"><x-admin.icon name="paper-airplane" /></span>
            <div><strong>{{ $kpi['quotesThisMonth'] }}</strong><span>Quotes sent this month</span></div>
        </div>
        <div class="kpi">
            <span class="stat-icon" style="background:#fef3c7;color:#b45309"><x-admin.icon name="chart-bar" /></span>
            <div><strong>{{ $kpi['conversion'] }}%</strong><span>Conversion (this FY)</span></div>
        </div>
        <div class="kpi">
            <span class="stat-icon" style="background:#ede9fe;color:#7c3aed"><x-admin.icon name="bolt" /></span>
            <div><strong>{{ $kpi['avgResponse'] !== null ? India::duration($kpi['avgResponse']) : '—' }}</strong><span>Avg first response (90 days)</span></div>
        </div>
    </div>

    @if ($unmatched || $failures || $incomplete || $duplicates)
        <div class="flex flex-wrap gap-2 mb-4">
            @if ($unmatched)
                <a href="{{ route('admin.crm.emails.unmatched') }}" class="crm-alert purple" style="margin:0"><x-admin.icon name="envelope-open" /> {{ $unmatched }} unmatched {{ Str::plural('email', $unmatched) }} to link</a>
            @endif
            @if ($failures)
                <a href="{{ route('admin.crm.leads.index', ['flag' => 'email_failed', 'view' => 'all']) }}" class="crm-alert red" style="margin:0"><x-admin.icon name="exclamation-triangle" /> {{ $failures }} {{ Str::plural('lead', $failures) }} with failed email delivery</a>
            @endif
            @if ($incomplete)
                <a href="{{ route('admin.crm.leads.index', ['flag' => 'incomplete']) }}" class="crm-alert amber" style="margin:0"><x-admin.icon name="information-circle" /> {{ $incomplete }} incomplete qualification</a>
            @endif
            @if ($duplicates)
                <a href="{{ route('admin.crm.leads.index', ['flag' => 'duplicate']) }}" class="crm-alert amber" style="margin:0"><x-admin.icon name="user-group" /> {{ $duplicates }} possible {{ Str::plural('duplicate', $duplicates) }} to review</a>
            @endif
        </div>
    @endif

    {{-- FR-8.2 stage buckets --}}
    <div class="section-head">
        <h2>Pipeline stages</h2>
        <span class="muted small">Click a stage for its priority-sorted list</span>
    </div>
    <div class="crm-buckets">
        @foreach ($buckets as $bucket)
            <a href="{{ route('admin.crm.leads.index', ['stage' => $bucket['stage']]) }}" class="crm-bucket" style="--c: {{ $bucket['color'] }}">
                <div class="b-label">{{ $bucket['label'] }}</div>
                <div class="b-count">{{ $bucket['count'] }}</div>
                <div class="b-meta">
                    <span>{{ India::money($bucket['value']) }}</span>
                    @if ($bucket['breached'])
                        <span class="b-breach"><i class="fas fa-triangle-exclamation"></i> {{ $bucket['breached'] }}</span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header">
            <h2><x-admin.icon name="bolt" /> Needs action now</h2>
            <a href="{{ route('admin.crm.leads.index') }}" class="link small">All open leads →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Lead</th><th>Customer</th><th>Stage</th><th>Why</th><th>SLA</th><th class="num">Value</th></tr></thead>
                <tbody>
                    @forelse ($actionList as $lead)
                        <tr class="{{ $lead->sla()->isBreached() ? 'row-breached' : ($lead->sla()->isWarning() ? 'row-warning' : '') }}">
                            <td class="nowrap"><a class="link" href="{{ route('admin.crm.leads.show', $lead) }}">{{ $lead->reference }}</a></td>
                            <td>{{ $lead->company_name ?: $lead->contact_name }}<div class="muted small">{{ $lead->state?->name }}</div></td>
                            <td><x-crm.stage :stage="$lead->stage" /></td>
                            <td><span class="badge {{ Priority::TIERS[$lead->priority_tier][1] }}">{{ Priority::TIERS[$lead->priority_tier][0] }}</span></td>
                            <td><x-crm.sla :sla="$lead->sla()" /></td>
                            <td class="num">{{ India::money($lead->estimated_value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><x-admin.icon name="check-circle" />Nothing is overdue. Great work.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
