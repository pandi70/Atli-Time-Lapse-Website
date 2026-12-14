@extends('admin.layouts.app')

@section('title', 'Serial '.$serial->serial)

@php use App\Support\Crm\India; use App\Models\RmaEntry; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-barcode" class="head-icon" /> {{ $serial->serial }} <span class="badge {{ $serial->statusColor() }}">{{ $serial->statusLabel() }}</span></h1>
            <p class="page-sub">{{ $serial->product->name }} ({{ $serial->product->sku }})</p>
        </div>
        <div class="page-actions"><a href="{{ route('admin.erp.serials.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Serials</a></div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="clock" /> Lifecycle</h2></div>
                <div class="card-body small">
                    <ol class="space-y-2">
                        <li><strong>Inward</strong> · {{ $serial->inward_date?->format('d M Y') ?? '—' }} {{ $serial->inward_reference ? '· '.$serial->inward_reference : '' }}</li>
                        @foreach ($movements as $m)
                            <li><strong>{{ $m->typeLabel() }}</strong> · {{ India::ist($m->created_at, 'd M Y') }} · {{ $m->from?->code ?? '—' }} → {{ $m->to?->code ?? ($m->type === 'dispatch' ? 'customer' : '—') }}
                                <span class="muted">{{ $m->reference }}</span></li>
                        @endforeach
                        @if ($serial->dispatch)<li><strong>Dispatched</strong> · challan {{ $serial->dispatch->challan_number }} · {{ $serial->dispatch->dispatch_date->format('d M Y') }}</li>@endif
                        @if ($serial->invoice)<li><strong>Invoiced</strong> · <a class="link" href="{{ route('admin.erp.invoices.show', $serial->invoice) }}">{{ $serial->invoice->invoice_number }}</a></li>@endif
                        @foreach ($serial->rmas->reverse() as $rma)
                            <li><strong>RMA {{ $rma->rma_number }}</strong> · {{ $rma->received_date->format('d M Y') }} · {{ $rma->statusLabel() }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="wrench-screwdriver" /> RMA log</h2></div>
                <div class="card-body space-y-4 small">
                    @forelse ($serial->rmas as $rma)
                        <div class="border rounded p-3 space-y-2">
                            <div class="flex justify-between"><strong>{{ $rma->rma_number }}</strong>
                                <span><span class="badge {{ $rma->isOpen() ? 'badge-purple' : 'badge-gray' }}">{{ $rma->statusLabel() }}</span>
                                    <span class="badge {{ $rma->under_warranty ? 'badge-green' : 'badge-red' }}">{{ $rma->under_warranty ? 'In warranty' : 'Out of warranty' }}</span></span></div>
                            <div>Received {{ $rma->received_date->format('d M Y') }} · logged by {{ $rma->creator?->name ?? '—' }}</div>
                            <div class="muted">{{ $rma->issue }}</div>
                            @if ($rma->resolution)<div><strong>Resolution:</strong> {{ $rma->resolution }}</div>@endif
                            @if ($rma->replacement)<div>Replaced with <a class="link" href="{{ route('admin.erp.serials.show', $rma->replacement) }}">{{ $rma->replacement->serial }}</a></div>@endif
                            @if ($rma->isOpen())
                                @can('rma.manage')
                                    <form method="POST" action="{{ route('admin.erp.rma.update', $rma) }}" class="grid gap-2 sm:grid-cols-3">@csrf @method('PUT')
                                        <select name="status" class="form-control">@foreach (RmaEntry::STATUSES as $k => $l)<option value="{{ $k }}" @selected($rma->status === $k)>{{ $l }}</option>@endforeach</select>
                                        <select name="replacement_serial_id" class="form-control"><option value="">Replacement unit (if replaced)</option>@foreach ($replacements as $r)<option value="{{ $r->id }}">{{ $r->serial }} · {{ $r->location?->code }}</option>@endforeach</select>
                                        <input type="text" name="resolution" class="form-control" maxlength="2000" placeholder="Resolution">
                                        <button class="btn btn-light btn-sm sm:col-span-3" style="justify-self:start">Update RMA</button>
                                        @foreach (['resolution', 'replacement_serial_id'] as $f)@error($f)<p class="text-red-600 small sm:col-span-3">{{ $message }}</p>@enderror @endforeach
                                    </form>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <p class="muted">No RMA cases.</p>
                    @endforelse

                    @can('rma.manage')
                        @if (! $serial->rmas->contains(fn ($r) => $r->isOpen()) && in_array($serial->status, ['dispatched', 'returned'], true))
                            <form method="POST" action="{{ route('admin.erp.rma.store', $serial) }}" class="grid gap-2 sm:grid-cols-4 border-t pt-3">@csrf
                                <div><label class="form-label">Received on</label><input type="date" name="received_date" class="form-control" required max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}"></div>
                                <div class="sm:col-span-3"><label class="form-label">Reported issue</label><input type="text" name="issue" class="form-control" required minlength="5" maxlength="2000"></div>
                                <button class="btn btn-primary btn-sm" style="justify-self:start">Open RMA</button>
                                @error('issue')<p class="text-red-600 small sm:col-span-4">{{ $message }}</p>@enderror
                            </form>
                        @endif
                    @endcan
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="shield-check" /> Warranty</h2></div>
                <div class="card-body small space-y-1">
                    @if ($serial->warranty_end)
                        <div><strong>{{ $serial->warranty_start->format('d M Y') }} → {{ $serial->warranty_end->format('d M Y') }}</strong></div>
                        <span class="badge {{ $serial->warrantyActive() ? 'badge-green' : 'badge-red' }}">{{ $serial->warrantyActive() ? 'Active · '.today()->diffInDays($serial->warranty_end).' days left' : 'Expired' }}</span>
                    @else
                        <p class="muted">Starts when the unit is dispatched to a customer.</p>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="building-office" /> Now with</h2></div>
                <div class="card-body small space-y-1">
                    @if ($serial->account)
                        <a class="link" href="{{ route('admin.crm.accounts.show', $serial->account) }}">{{ $serial->account->name }}</a>
                        @if ($serial->salesOrder)<div>Order <a class="link" href="{{ route('admin.erp.sales-orders.show', $serial->salesOrder) }}">{{ $serial->salesOrder->so_number }}</a></div>@endif
                    @elseif ($serial->location)
                        {{ $serial->location->name }} ({{ $serial->location->code }})
                    @else
                        <span class="muted">—</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
