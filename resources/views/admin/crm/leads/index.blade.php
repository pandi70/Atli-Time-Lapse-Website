@extends('admin.layouts.app')

@section('title', 'Leads')

@php
    use App\Support\Crm\India;
    use App\Support\Crm\Pipeline;
    use App\Support\Crm\Priority;
    $active = array_filter($filters, fn ($v, $k) => filled($v) && ! in_array($k, ['view', 'stage', 'q'], true), ARRAY_FILTER_USE_BOTH);
@endphp

@section('content')
    <x-admin.index-header icon="clipboard" :title="$filters['stage'] ? Pipeline::label($filters['stage']) : 'Leads'" :count="$leads->total()"
        subtitle="Sorted by priority: SLA breached → unread reply → SLA warning → overdue follow-up → due today → others.">
        @can('leads.create')
            <a href="{{ route('admin.crm.leads.create') }}" class="btn btn-primary"><x-admin.icon name="plus" /> New Lead</a>
        @endcan
    </x-admin.index-header>

    <div class="card">
        {{-- Stage tabs --}}
        <div class="status-tabs">
            @foreach (['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $key => $label)
                <a href="{{ route('admin.crm.leads.index', array_merge(request()->except(['stage', 'page', 'view']), ['view' => $key])) }}"
                   class="{{ ! $filters['stage'] && $filters['view'] === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            @foreach (Pipeline::STAGES as $stage => [$label])
                <a href="{{ route('admin.crm.leads.index', array_merge(request()->except(['stage', 'page', 'view']), ['stage' => $stage])) }}"
                   class="{{ $filters['stage'] === $stage ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        {{-- FR-8.3 search & filters --}}
        <form method="GET" class="toolbar" action="{{ route('admin.crm.leads.index') }}">
            @if ($filters['stage'])<input type="hidden" name="stage" value="{{ $filters['stage'] }}">@endif
            <input type="hidden" name="view" value="{{ $filters['view'] }}">
            <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Lead ID, name, company, mobile, email, GSTIN, pincode, quote no." style="min-width:320px">
            <select name="state_id" class="form-control">
                <option value="">All states</option>
                @foreach ($states as $state)
                    <option value="{{ $state->id }}" @selected($filters['state_id'] == $state->id)>{{ $state->name }}</option>
                @endforeach
            </select>
            <select name="product" class="form-control">
                <option value="">All models</option>
                @foreach ($products as $product)
                    @php $sku = strtoupper($product->sku ?: $product->name); @endphp
                    <option value="{{ $sku }}" @selected($filters['product'] === $sku)>{{ $product->name }}</option>
                @endforeach
            </select>
            <select name="source" class="form-control">
                <option value="">All sources</option>
                @foreach (Pipeline::SOURCES as $key => $label)
                    <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="sla" class="form-control">
                <option value="">Any SLA status</option>
                @foreach (['breached' => 'SLA breached', 'warning' => 'SLA warning', 'ok' => 'Within SLA', 'paused' => 'SLA paused'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['sla'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="flag" class="form-control">
                <option value="">Any flag</option>
                @foreach (['non_standard' => 'Non-standard T&C / price', 'unread' => 'Unread customer reply', 'incomplete' => 'Incomplete qualification', 'duplicate' => 'Possible duplicate', 'email_failed' => 'Email delivery failed'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['flag'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control" title="Created from">
            <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control" title="Created to">
            <button type="submit" class="btn btn-primary btn-sm"><x-admin.icon name="magnifying-glass" /> Filter</button>
            @if ($filters['q'] || $active)
                <a href="{{ route('admin.crm.leads.index', array_filter(['stage' => $filters['stage'], 'view' => $filters['view']])) }}" class="btn btn-light btn-sm">Clear</a>
            @endif
            <span class="muted small" style="margin-left:auto">
                {{ India::money($pipelineValue) }} pipeline
                @if ($breached) · <strong style="color:#dc2626">{{ $breached }} breached</strong>@endif
            </span>
        </form>

        @can('leads.reassign')
            {{-- FR-2P-1.4 bulk reassignment: tick rows, choose the new owner, give a reason. --}}
            <form method="POST" action="{{ route('admin.crm.leads.bulk-assign') }}" id="bulk-assign" class="toolbar bulk-bar">
                @csrf
                <strong class="small"><x-admin.icon name="arrows" /> Reassign ticked leads</strong>
                <select name="distributor_id" class="form-control" aria-label="Distributor">
                    <option value="">Central (no distributor)</option>
                    @foreach ($assignDistributors as $d)<option value="{{ $d->id }}">{{ $d->company_name }}</option>@endforeach
                </select>
                <select name="assigned_user_id" class="form-control" aria-label="Owner">
                    <option value="">Central Admin queue</option>
                    @foreach ($assignees as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
                <input type="text" name="reason" class="form-control" required minlength="3" maxlength="500" placeholder="Reason (required)">
                <button class="btn btn-primary btn-sm">Reassign</button>
                @error('lead_ids')<span class="text-red-600 small">{{ $message }}</span>@enderror
                @error('reason')<span class="text-red-600 small">{{ $message }}</span>@enderror
            </form>
        @endcan

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>@can('leads.reassign')<th style="width:28px"><input type="checkbox" aria-label="Select all" onclick="document.querySelectorAll('.lead-pick').forEach(c => c.checked = this.checked)"></th>@endcan<th>Lead</th><th>Customer</th><th>Location</th><th>Models</th><th>Stage</th><th>Priority</th><th>SLA</th><th>Follow-up</th><th class="num">Value</th></tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        @php $sla = $lead->sla(); @endphp
                        <tr class="{{ $sla->isBreached() ? 'row-breached' : ($sla->isWarning() ? 'row-warning' : '') }}">
                            @can('leads.reassign')<td><input type="checkbox" class="lead-pick" name="lead_ids[]" value="{{ $lead->id }}" form="bulk-assign" aria-label="Select {{ $lead->reference }}"></td>@endcan
                            <td class="nowrap">
                                <a class="link" href="{{ route('admin.crm.leads.show', $lead) }}"><strong>{{ $lead->reference }}</strong></a>
                                <div class="muted small">{{ $lead->sourceLabel() }} · {{ India::ist($lead->created_at, 'd M') }}</div>
                            </td>
                            <td>
                                {{ $lead->company_name ?: $lead->contact_name }}
                                <div class="muted small">{{ $lead->contact_name }}@if ($lead->mobile) · {{ $lead->mobile }}@endif</div>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @if ($lead->unread_reply_at)<span class="badge badge-purple"><i class="fas fa-envelope"></i> Reply</span>@endif
                                    @if ($lead->is_incomplete)<span class="badge badge-yellow">Incomplete</span>@endif
                                    @if ($lead->possible_duplicate)<span class="badge badge-yellow">Possible duplicate</span>@endif
                                    @if ($lead->email_failed_at)<span class="badge badge-red">Email failed</span>@endif
                                    @if ($lead->activeQuote?->hasDeviation())<span class="badge badge-red" title="Non-standard T&Cs or below-floor price">Non-standard</span>@endif
                                </div>
                            </td>
                            <td class="small">{{ $lead->city }}<div class="muted">{{ $lead->state?->name }}</div></td>
                            <td class="small">{{ $lead->items->map(fn ($i) => $i->sku_code.'×'.$i->quantity)->implode(', ') ?: '—' }}</td>
                            <td><x-crm.stage :stage="$lead->stage" /></td>
                            <td><span class="badge {{ Priority::TIERS[$lead->priority_tier][1] }}">{{ Priority::TIERS[$lead->priority_tier][0] }}</span></td>
                            <td><x-crm.sla :sla="$sla" /></td>
                            <td class="small nowrap">
                                @php $fu = Priority::followUpAt($lead); @endphp
                                @if ($fu)
                                    <span class="{{ $fu->isPast() ? 'text-red-600 font-semibold' : '' }}">{{ India::ist($fu, 'd M, h:i A') }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="num">{{ India::money($lead->estimated_value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty"><x-admin.icon name="clipboard" />No leads match these filters.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $leads->links('admin.partials.pagination') }}
    </div>
@endsection
