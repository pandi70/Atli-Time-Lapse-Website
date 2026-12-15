@extends('admin.layouts.app')

@section('title', $distributor->exists ? $distributor->company_name : 'New distributor')

@php use App\Models\Distributor; @endphp

@section('content')
    <div class="page-head">
        <h1><x-admin.icon name="map" class="head-icon" /> {{ $distributor->exists ? $distributor->company_name : 'New distributor' }}</h1>
        <div class="page-actions">
            <a href="{{ route('admin.crm.distributors.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>
            @if ($distributor->exists)<x-admin.delete-button :action="route('admin.crm.distributors.destroy', $distributor)" label="Delete" />@endif
        </div>
    </div>

    <form method="POST" action="{{ $distributor->exists ? route('admin.crm.distributors.update', $distributor) : route('admin.crm.distributors.store') }}" class="space-y-4" enctype="multipart/form-data">
        @csrf @if ($distributor->exists) @method('PUT') @endif
        <div class="card card-body grid gap-4 sm:grid-cols-6">
            <div class="sm:col-span-3"><label class="form-label">Company name *</label><input type="text" name="company_name" class="form-control" required maxlength="150" value="{{ old('company_name', $distributor->company_name) }}"></div>
            <div class="sm:col-span-3"><label class="form-label">Legal entity</label><input type="text" name="legal_name" class="form-control" maxlength="150" value="{{ old('legal_name', $distributor->legal_name) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">GSTIN</label><input type="text" name="gstin" class="form-control uppercase" maxlength="15" value="{{ old('gstin', $distributor->gstin) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Registered billing state *</label>
                <select name="billing_state_id" class="form-control" required><option value="">Select</option>
                    @foreach ($states as $s)<option value="{{ $s->id }}" @selected(old('billing_state_id', $distributor->billing_state_id) == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="form-label">Billing mode *</label>
                <select name="billing_mode" class="form-control">@foreach (Distributor::BILLING_MODES as $k => $l)<option value="{{ $k }}" @selected(old('billing_mode', $distributor->billing_mode) === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="form-label">Primary contact</label><input type="text" name="contact_name" class="form-control" maxlength="120" value="{{ old('contact_name', $distributor->contact_name) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Email * (lead alerts & quote BCC)</label><input type="email" name="email" class="form-control" required maxlength="150" value="{{ old('email', $distributor->email) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Mobile</label><input type="tel" name="phone" class="form-control" maxlength="20" value="{{ old('phone', $distributor->phone) }}"></div>
            <div class="sm:col-span-4"><label class="form-label">Bank details (co-branded documents)</label><textarea name="bank_details" rows="2" class="form-control" maxlength="1000">{{ old('bank_details', $distributor->bank_details) }}</textarea></div>
            <div class="sm:col-span-4">
                <label class="form-label">Letterhead / co-branding logo <span class="muted">(PNG or JPG, max 1 MB)</span></label>
                @if ($distributor->logo_path)
                    <div class="flex items-center gap-3 mb-2"><img src="{{ asset('storage/'.$distributor->logo_path) }}" alt="" style="height:36px">
                        <label class="small"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label></div>
                @endif
                <input type="file" name="logo" accept="image/png,image/jpeg" class="form-control">
                <p class="help">Direct-billing distributors issue quotes and invoices under their own name and logo; commission-model distributors appear as a co-brand next to ATLI.</p>
                @error('logo')<p class="text-red-600 small">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2"><label class="form-label">Status *</label>
                <select name="status" class="form-control" id="distStatus">@foreach (Distributor::STATUSES as $k => $l)<option value="{{ $k }}" @selected(old('status', $distributor->status) === $k)>{{ $l }}</option>@endforeach</select></div>
            @if ($distributor->exists && $distributor->isActive() && $openLeads)
                <div class="sm:col-span-6 crm-alert amber" id="reassignBox" hidden>
                    <div class="grow">Suspending moves <strong>{{ $openLeads }} open lead(s)</strong> to:
                        <select name="reassign_to" class="form-control mt-1" style="max-width:320px">
                            <option value="central">Central Admin</option>
                            @foreach ($others as $o)<option value="{{ $o->id }}">{{ $o->company_name }}</option>@endforeach
                        </select>
                        <span class="help">Closed deals keep their original attribution.</span></div>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header"><h2>Assigned states</h2><span class="muted small">One active distributor per state</span></div>
            <div class="card-body grid gap-2 sm:grid-cols-3">
                @foreach ($states as $s)
                    <label class="form-check {{ isset($taken[$s->id]) ? 'opacity-50' : '' }}">
                        <input type="checkbox" name="state_ids[]" value="{{ $s->id }}" @checked(in_array($s->id, old('state_ids', $selected))) @disabled(isset($taken[$s->id]))>
                        {{ $s->name }} @if (isset($taken[$s->id]))<span class="muted small">({{ $taken[$s->id] }})</span>@endif
                    </label>
                @endforeach
            </div>
        </div>
        <button class="btn btn-primary"><x-admin.icon name="check" /> Save</button>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const s = document.getElementById('distStatus'), box = document.getElementById('reassignBox');
    if (!s || !box) return;
    const t = () => { box.hidden = s.value === 'active'; };
    s.addEventListener('change', t); t();
})();
</script>
@endpush
