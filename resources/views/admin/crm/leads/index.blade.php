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
        <div class="status-tabs status-tabs-row">
            @foreach (['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $key => $label)
                <a href="{{ route('admin.crm.leads.index', array_merge(request()->except(['stage', 'page', 'view']), ['view' => $key])) }}"
                   class="{{ ! $filters['stage'] && $filters['view'] === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            @foreach (Pipeline::STAGES as $stage => [$label])
                <a href="{{ route('admin.crm.leads.index', array_merge(request()->except(['stage', 'page', 'view']), ['stage' => $stage])) }}"
                   class="{{ $filters['stage'] === $stage ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            @if ($filters['q'] || $active)
                <a href="{{ route('admin.crm.leads.index', array_filter(['stage' => $filters['stage'], 'view' => $filters['view']])) }}" class="tab-reset" title="Remove the search and filters"><x-admin.icon name="x-mark" /> Clear filters</a>
            @endif
            <span class="tabs-summary muted small">
                {{ India::money($pipelineValue) }} pipeline
                @if ($breached) · <strong style="color:#dc2626">{{ $breached }} breached</strong>@endif
            </span>
        </div>

        {{-- FR-8.3 search & filters --}}
        <form method="GET" class="list-head" role="search" action="{{ route('admin.crm.leads.index') }}">
            @if ($filters['stage'])<input type="hidden" name="stage" value="{{ $filters['stage'] }}">@endif
            <input type="hidden" name="view" value="{{ $filters['view'] }}">
            <div class="list-filters">
            <select name="state_id" class="form-control" aria-label="State">
                <option value="">All states</option>
                @foreach ($states as $state)
                    <option value="{{ $state->id }}" @selected($filters['state_id'] == $state->id)>{{ $state->name }}</option>
                @endforeach
            </select>
            <select name="product" class="form-control" aria-label="Model">
                <option value="">All models</option>
                @foreach ($products as $product)
                    @php $sku = strtoupper($product->sku ?: $product->name); @endphp
                    <option value="{{ $sku }}" @selected($filters['product'] === $sku)>{{ $product->name }}</option>
                @endforeach
            </select>
            <select name="source" class="form-control" aria-label="Source">
                <option value="">All sources</option>
                @foreach (Pipeline::SOURCES as $key => $label)
                    <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="sla" class="form-control" aria-label="SLA status">
                <option value="">Any SLA status</option>
                @foreach (['breached' => 'SLA breached', 'warning' => 'SLA warning', 'ok' => 'Within SLA', 'paused' => 'SLA paused'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['sla'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="flag" class="form-control" aria-label="Flag">
                <option value="">Any flag</option>
                @foreach (['non_standard' => 'Non-standard T&C / price', 'unread' => 'Unread customer reply', 'incomplete' => 'Incomplete qualification', 'duplicate' => 'Possible duplicate', 'email_failed' => 'Email delivery failed'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['flag'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control" title="Created from">
            <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control" title="Created to">
            </div>
            <div class="list-search">
                <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search lead ID, name, company, mobile, email, GSTIN…" aria-label="Search leads">
                <button type="submit" class="btn btn-light"><x-admin.icon name="magnifying-glass" /> Search</button>
            </div>
        </form>


        <div class="table-wrap">
            <table class="lead-table">
                <thead>
                    <tr><th>Lead</th><th>Customer</th><th>Location</th><th>Models</th><th>Stage</th><th>Priority</th><th>SLA</th><th>Follow-up</th><th class="num">Value</th></tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        @php
                            $sla = $lead->sla();
                            $fu = Priority::followUpAt($lead);
                            $models = $lead->items->map(fn ($i) => $i->sku_code.' ×'.$i->quantity);
                            $customer = $lead->company_name ?: $lead->contact_name;
                            $place = collect([$lead->city, $lead->state?->name])->filter()->implode(', ');
                        @endphp
                        <tr class="{{ $sla->isBreached() ? 'row-breached' : ($sla->isWarning() ? 'row-warning' : '') }}" data-href="{{ route('admin.crm.leads.show', $lead) }}">
                            <td>
                                <a class="link" href="{{ route('admin.crm.leads.show', $lead) }}" title="{{ $lead->sourceLabel() }} · received {{ India::ist($lead->created_at, 'd M Y, h:i A') }}"><strong>{{ $lead->reference }}</strong></a>
                                @if ($lead->unread_reply_at)<span class="flag-chip is-purple" title="Unread customer reply"><i class="fas fa-envelope"></i></span>@endif
                                @if ($lead->is_incomplete)<span class="flag-chip is-yellow" title="Incomplete: product, state or pincode missing"><i class="fas fa-circle-exclamation"></i></span>@endif
                                @if ($lead->possible_duplicate)<span class="flag-chip is-yellow" title="Possible duplicate customer"><i class="fas fa-clone"></i></span>@endif
                                @if ($lead->email_failed_at)<span class="flag-chip is-red" title="Email delivery failed"><i class="fas fa-triangle-exclamation"></i></span>@endif
                                @if ($lead->activeQuote?->hasDeviation())<span class="flag-chip is-red" title="Non-standard T&amp;Cs or below-floor price"><i class="fas fa-flag"></i></span>@endif
                            </td>
                            <td>
                                <span class="trunc" style="--w:190px" title="{{ $customer }}&#10;{{ $lead->contact_name }}{{ $lead->mobile ? ' · '.$lead->mobile : '' }}">{{ $customer }}@if ($lead->company_name && $lead->contact_name)<span class="muted"> · {{ $lead->contact_name }}</span>@endif</span>
                            </td>
                            <td><span class="trunc" style="--w:130px" title="{{ $place }}">{{ $place ?: '—' }}</span></td>
                            <td>
                                @if ($models->isEmpty())
                                    <span class="muted">—</span>
                                @else
                                    <span class="trunc" style="--w:150px" title="{{ $models->implode(', ') }}">{{ $models->first() }}@if ($models->count() > 1)<span class="muted"> +{{ $models->count() - 1 }} more</span>@endif</span>
                                @endif
                            </td>
                            <td><x-crm.stage :stage="$lead->stage" short /></td>
                            <td><span class="badge {{ Priority::TIERS[$lead->priority_tier][1] }}">{{ Priority::TIERS[$lead->priority_tier][2] ?? Priority::TIERS[$lead->priority_tier][0] }}</span></td>
                            <td><x-crm.sla :sla="$sla" /></td>
                            <td>
                                @if ($fu)
                                    <span class="{{ $fu->isPast() ? 'text-red-600 font-semibold' : '' }}" title="{{ $fu->isPast() ? 'Overdue' : 'Next follow-up' }}">{{ India::ist($fu, 'd M, h:i A') }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="num">{{ India::money($lead->estimated_value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><x-admin.icon name="clipboard" />No leads match these filters.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $leads->links('admin.partials.pagination') }}
    </div>
@endsection
