@extends('admin.layouts.app')

@section('title', $account->name)

@php
    use App\Models\Account;
    use App\Support\Crm\India;
    $canManage = auth()->user()->can('customers.manage');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="building-office" class="head-icon" /> {{ $account->name }}
                <span class="badge {{ $account->status === 'active_customer' ? 'badge-green' : 'badge-gray' }}">{{ Account::STATUSES[$account->status] ?? $account->status }}</span>
                @if ($account->possible_duplicate)<span class="badge badge-yellow">Possible duplicate</span>@endif</h1>
            <p class="page-sub">{{ $account->gstin ? 'GSTIN '.$account->gstin.' · ' : '' }}{{ $account->fullBillingAddress() ?: 'No address yet' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.accounts.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Customers</a>
            @if ($canManage)
                <a href="{{ route('admin.crm.accounts.edit', $account) }}" class="btn btn-light"><x-admin.icon name="pencil" /> Edit</a>
                <button type="button" class="btn btn-light" data-modal-open="mergeModal"><x-admin.icon name="arrows" /> Merge into…</button>
            @endif
        </div>
    </div>

    @if ($account->mergedInto)
        <div class="crm-alert amber"><x-admin.icon name="information-circle" /> This record was merged into <a class="link" href="{{ route('admin.crm.accounts.show', $account->mergedInto) }}">{{ $account->mergedInto->name }}</a>.</div>
    @endif

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="clipboard" /> Leads</h2></div>
                <div class="table-wrap"><table>
                    <thead><tr><th>Lead</th><th>Contact</th><th>Stage</th><th class="num">Value</th><th>Created</th></tr></thead>
                    <tbody>
                        @forelse ($leads as $lead)
                            <tr><td><a class="link" href="{{ route('admin.crm.leads.show', $lead) }}">{{ $lead->reference }}</a></td>
                                <td>{{ $lead->contact_name }}</td><td><x-crm.stage :stage="$lead->stage" /></td>
                                <td class="num">{{ India::money($lead->estimated_value) }}</td><td class="small">{{ India::ist($lead->created_at, 'd M Y') }}</td></tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">No leads.</div></td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </div>

            @if ($orders->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="document-check" /> Purchase orders</h2></div>
                    <div class="table-wrap"><table>
                        <thead><tr><th>PO</th><th>Date</th><th>Lead</th><th class="num">Value</th></tr></thead>
                        <tbody>@foreach ($orders as $po)<tr><td>{{ $po->po_number }}</td><td>{{ $po->po_date->format('d M Y') }}</td><td>{{ $po->lead->reference }}</td><td class="num">{{ India::money($po->po_value) }}</td></tr>@endforeach</tbody>
                    </table></div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="shield" /> Change history</h2></div>
                <div class="timeline">
                    @forelse ($history as $log)
                        <div class="tl-item" style="grid-template-columns:1fr">
                            <div>
                                <div class="tl-title">{{ $log->entity_type }} {{ $log->action }}</div>
                                <div class="tl-meta">{{ India::ist($log->created_at) }} · {{ $log->user?->name ?? 'System' }}</div>
                                @if ($log->action === 'updated')
                                    <div class="tl-body">@foreach ($log->new_values ?? [] as $field => $new){{ $field }}: <span class="diff-removed">{{ is_scalar($log->old_values[$field] ?? null) ? $log->old_values[$field] : json_encode($log->old_values[$field] ?? null) }}</span> → <span class="diff-added">{{ is_scalar($new) ? $new : json_encode($new) }}</span>
@endforeach</div>
                                @elseif ($log->remarks)<div class="tl-body">{{ $log->remarks }}</div>@endif
                            </div>
                        </div>
                    @empty
                        <div class="empty">No changes recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="users" /> Contacts</h2>
                    @if ($canManage)<button type="button" class="btn btn-light btn-sm" data-modal-open="contactNew"><x-admin.icon name="plus" /> Add</button>@endif</div>
                <div class="card-body space-y-3 small">
                    @foreach ($contacts as $contact)
                        <div class="{{ $contact->is_active ? '' : 'opacity-50' }}">
                            <strong>{{ $contact->name }}</strong>
                            @if ($contact->is_primary)<span class="badge badge-blue">Primary</span>@endif
                            @unless ($contact->is_active)<span class="badge badge-gray">Inactive</span>@endunless
                            <div class="muted">{{ $contact->designation }}</div>
                            <div>{{ $contact->mobile ? '+91 '.$contact->mobile : '' }} {{ $contact->email }}</div>
                            @if ($canManage)<button type="button" class="link small" data-modal-open="contact{{ $contact->id }}">Edit</button>@endif
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="information-circle" /> Details</h2></div>
                <div class="card-body small space-y-1">
                    <div>Industry: {{ $account->industry ?: '—' }}</div>
                    <div>Ship to: {{ $account->shipping_address ?: '—' }}</div>
                    <div>Credit limit: {{ $account->credit_limit ? India::money($account->credit_limit) : '—' }}</div>
                    <div>Payment terms: {{ $account->payment_terms ?: '—' }}</div>
                    <div class="muted">Created {{ India::ist($account->created_at) }}</div>
                </div>
            </div>
        </div>
    </div>

    @if ($canManage)
        @foreach ($contacts->push(new \App\Models\Contact(['is_active' => true])) as $contact)
            @php $id = $contact->exists ? 'contact'.$contact->id : 'contactNew'; @endphp
            <div class="modal" id="{{ $id }}" hidden>
                <div class="modal-backdrop" data-modal-close></div>
                <form method="POST" action="{{ $contact->exists ? route('admin.crm.contacts.update', $contact) : route('admin.crm.accounts.contacts.store', $account) }}" class="modal-panel">
                    @csrf @if ($contact->exists) @method('PUT') @endif
                    <div class="modal-head"><h2>{{ $contact->exists ? 'Edit contact' : 'Add contact' }}</h2><button type="button" class="spec-remove" data-modal-close><x-admin.icon name="x-mark" /></button></div>
                    <div class="modal-body grid gap-3 sm:grid-cols-2">
                        <div><label class="form-label">Name *</label><input type="text" name="name" class="form-control" required maxlength="120" value="{{ $contact->name }}"></div>
                        <div><label class="form-label">Designation</label><input type="text" name="designation" class="form-control" maxlength="100" value="{{ $contact->designation }}"></div>
                        <div><label class="form-label">Mobile</label><input type="tel" name="mobile" class="form-control" maxlength="20" value="{{ $contact->mobile }}"></div>
                        <div><label class="form-label">Email</label><input type="email" name="email" class="form-control" maxlength="150" value="{{ $contact->email }}"></div>
                        <label class="form-check"><input type="checkbox" name="is_primary" value="1" @checked($contact->is_primary)> Primary contact</label>
                        @if ($contact->exists)
                            <label class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($contact->is_active)> Active</label>
                        @endif
                    </div>
                    <div class="modal-foot"><span></span><button class="btn btn-primary">Save</button></div>
                </form>
            </div>
        @endforeach

        <div class="modal" id="mergeModal" hidden>
            <div class="modal-backdrop" data-modal-close></div>
            <form method="POST" action="{{ route('admin.crm.accounts.merge', $account) }}" class="modal-panel" data-confirm="Merge {{ $account->name }} into the selected customer? Its contacts, leads, quotes and POs move across.">
                @csrf
                <div class="modal-head"><h2><x-admin.icon name="arrows" /> Merge {{ $account->name }} into…</h2><button type="button" class="spec-remove" data-modal-close><x-admin.icon name="x-mark" /></button></div>
                <div class="modal-body space-y-3">
                    <select name="target_id" class="form-control" required>
                        <option value="">Choose the customer to keep</option>
                        @foreach ($mergeTargets as $t)<option value="{{ $t->id }}">{{ $t->name }}{{ $t->gstin ? ' · '.$t->gstin : '' }}</option>@endforeach
                    </select>
                    <input type="text" name="reason" class="form-control" required maxlength="500" placeholder="Reason (audit log)">
                    <p class="help">Sent quotes keep their original buyer details (immutable snapshots).</p>
                </div>
                <div class="modal-foot"><span></span><button class="btn btn-danger">Merge</button></div>
            </form>
        </div>
    @endif
@endsection
