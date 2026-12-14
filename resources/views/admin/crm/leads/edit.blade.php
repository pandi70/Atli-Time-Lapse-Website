@extends('admin.layouts.app')

@section('title', 'Edit '.$lead->reference)

@php
    $oldItems = old('items', $lead->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => $i->quantity, 'needs_solar' => $i->needs_solar])->all() ?: [['product_id' => '', 'quantity' => 1, 'needs_solar' => 0]]);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="pencil-square" class="head-icon" /> Edit {{ $lead->reference }}</h1>
            <p class="page-sub">Complete or correct the qualification. Customer Master records are edited separately (Central Admin only).</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.leads.show', $lead) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.crm.leads.update', $lead) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="lock_version" value="{{ $lead->lock_version }}">

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="identification" /> Contact & company</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-2"><label class="form-label">Contact name <span class="req">*</span></label>
                    <input type="text" name="contact_name" class="form-control" maxlength="120" required value="{{ old('contact_name', $lead->contact_name) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Mobile <span class="req">*</span></label>
                    <input type="tel" name="mobile" class="form-control" maxlength="20" required value="{{ old('mobile', $lead->mobile) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Email <span class="req">*</span></label>
                    <input type="email" name="email" class="form-control" maxlength="150" required value="{{ old('email', $lead->email) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Designation</label>
                    <input type="text" name="designation" class="form-control" maxlength="100" value="{{ old('designation', $lead->designation) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Company / builder <span class="req">*</span></label>
                    <input type="text" name="company_name" class="form-control" maxlength="150" required value="{{ old('company_name', $lead->company_name) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">GSTIN</label>
                    <input type="text" name="gstin" class="form-control uppercase" maxlength="15" value="{{ old('gstin', $lead->gstin) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Pincode <span class="req">*</span></label>
                    <input type="text" name="pincode" id="pincode" class="form-control" maxlength="6" required value="{{ old('pincode', $lead->pincode) }}" data-pincode-lookup>
                    <p class="help" id="pincodeHint">&nbsp;</p></div>
                <div class="sm:col-span-2"><label class="form-label">State <span class="req">*</span></label>
                    <select name="state_id" id="state_id" class="form-control" required>
                        <option value="">Select state</option>
                        @foreach ($states as $state)
                            <option value="{{ $state->id }}" @selected(old('state_id', $lead->state_id) == $state->id)>{{ $state->name }}</option>
                        @endforeach
                    </select></div>
                <div class="sm:col-span-2"><label class="form-label">City / district <span class="req">*</span></label>
                    <input type="text" name="city" id="city" class="form-control" maxlength="120" required value="{{ old('city', $lead->city) }}"></div>
                @role('central_admin')
                    <label class="form-check sm:col-span-6"><input type="checkbox" name="state_override" value="1"> Admin override: allow a state that does not match the pincode</label>
                @endrole
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><x-admin.icon name="camera" /> Models</h2>
                <button type="button" class="btn btn-light btn-sm" data-add-item><x-admin.icon name="plus" /> Add model</button>
            </div>
            <div class="card-body space-y-2" id="itemRows">
                @foreach ($oldItems as $i => $item)
                    <div class="grid gap-2 sm:grid-cols-12 items-center" data-item-row>
                        <select name="items[{{ $i }}][product_id]" class="form-control sm:col-span-6" required>
                            <option value="">Select model</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(($item['product_id'] ?? '') == $product->id)>{{ $product->name }}{{ $product->sku ? ' ('.$product->sku.')' : '' }}</option>
                            @endforeach
                        </select>
                        <input type="number" name="items[{{ $i }}][quantity]" class="form-control sm:col-span-2" min="1" max="10000" value="{{ $item['quantity'] ?? 1 }}" required>
                        <label class="form-check sm:col-span-3">
                            <input type="hidden" name="items[{{ $i }}][needs_solar]" value="0">
                            <input type="checkbox" name="items[{{ $i }}][needs_solar]" value="1" @checked($item['needs_solar'] ?? false)> Needs solar kit
                        </label>
                        <button type="button" class="btn btn-light btn-sm sm:col-span-1" data-remove-item><x-admin.icon name="trash" /></button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="chat-bubble-bottom-center-text" /> Project notes</h2></div>
            <div class="card-body"><textarea name="project_notes" rows="4" maxlength="2000" class="form-control">{{ old('project_notes', $lead->project_notes) }}</textarea></div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Save</button>
            <a href="{{ route('admin.crm.leads.show', $lead) }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    @include('admin.crm.partials.lead-form-script')
@endpush
