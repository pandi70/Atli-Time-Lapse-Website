@extends('admin.layouts.app')

@section('title', 'Distributors')

@php use App\Models\Distributor; @endphp

@section('content')
    <x-admin.index-header icon="map" title="State distributors" :count="$distributors->count()" create-label="New distributor" :create-route="route('admin.crm.distributors.create')"
        subtitle="Territory routing: a lead from a state mapped to an active distributor is assigned to them. Unmapped states route to Central Admin (the Phase 1 default)." />

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Distributor</th><th>States</th><th>Billing</th><th>Users</th><th>Open leads</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($distributors as $d)
                        <tr>
                            <td><a class="link" href="{{ route('admin.crm.distributors.edit', $d) }}">{{ $d->company_name }}</a><div class="muted small">{{ $d->email }}</div></td>
                            <td class="small">{{ $d->states->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="small">{{ Distributor::BILLING_MODES[$d->billing_mode] ?? $d->billing_mode }}<div class="muted">{{ $d->billingState?->name }}</div></td>
                            <td>{{ $d->users_count }}</td>
                            <td>{{ $d->open_leads }}</td>
                            <td><span class="badge {{ $d->isActive() ? 'badge-green' : 'badge-gray' }}">{{ Distributor::STATUSES[$d->status] }}</span></td>
                            <td style="text-align:right"><a href="{{ route('admin.crm.distributors.edit', $d) }}" class="btn btn-edit btn-sm"><x-admin.icon name="pencil" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><x-admin.icon name="map" />No distributors yet. All leads route to Central Admin.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>States routed to Central Admin ({{ $unmapped->count() }})</h2></div>
        <div class="card-body small">{{ $unmapped->pluck('name')->implode(', ') }}</div>
    </div>
@endsection
