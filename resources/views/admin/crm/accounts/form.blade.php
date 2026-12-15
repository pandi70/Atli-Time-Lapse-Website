@extends('admin.layouts.app')

@section('title', $account->exists ? 'Edit '.$account->name : 'New customer')

@php use App\Models\Account; @endphp

@section('content')
    <div class="page-head">
        <h1><x-admin.icon name="building-office" class="head-icon" /> {{ $account->exists ? 'Edit '.$account->name : 'New customer' }}</h1>
        <div class="page-actions"><a href="{{ $account->exists ? route('admin.crm.accounts.show', $account) : route('admin.crm.accounts.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a></div>
    </div>

    @if ($account->exists)
        <div class="crm-alert blue"><x-admin.icon name="information-circle" /> Every change is recorded in the audit log with old and new values. Quotes already sent are not affected.</div>
    @endif

    <form method="POST" action="{{ $account->exists ? route('admin.crm.accounts.update', $account) : route('admin.crm.accounts.store') }}" class="card card-body space-y-4 max-w-4xl">
        @csrf
        @if ($account->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-6">
            <div class="sm:col-span-4"><label class="form-label">Legal / company name <span class="req">*</span></label>
                <input type="text" name="name" class="form-control" required maxlength="150" value="{{ old('name', $account->name) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">GSTIN</label>
                <input type="text" name="gstin" class="form-control uppercase" maxlength="15" value="{{ old('gstin', $account->gstin) }}"></div>
            <div class="sm:col-span-3"><label class="form-label">Billing address</label>
                <textarea name="billing_address" rows="2" class="form-control" maxlength="1000">{{ old('billing_address', $account->billing_address) }}</textarea></div>
            <div class="sm:col-span-3"><label class="form-label">Default shipping address</label>
                <textarea name="shipping_address" rows="2" class="form-control" maxlength="1000">{{ old('shipping_address', $account->shipping_address) }}</textarea></div>
            <div class="sm:col-span-2"><label class="form-label">State <span class="req">*</span></label>
                <select name="state_id" class="form-control" required>
                    <option value="">Select</option>
                    @foreach ($states as $state)<option value="{{ $state->id }}" @selected(old('state_id', $account->state_id) == $state->id)>{{ $state->name }}</option>@endforeach
                </select></div>
            <div class="sm:col-span-2"><label class="form-label">City</label>
                <input type="text" name="city" class="form-control" maxlength="120" value="{{ old('city', $account->city) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Pincode</label>
                <input type="text" name="pincode" class="form-control" maxlength="6" value="{{ old('pincode', $account->pincode) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Industry</label>
                <input type="text" name="industry" class="form-control" maxlength="100" placeholder="Builder, infra, govt…" value="{{ old('industry', $account->industry) }}"></div>
            <div class="sm:col-span-2"><label class="form-label">Status <span class="req">*</span></label>
                <select name="status" class="form-control">@foreach (Account::STATUSES as $k => $l)<option value="{{ $k }}" @selected(old('status', $account->status) === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="sm:col-span-1"><label class="form-label">Credit limit ₹</label>
                <input type="number" name="credit_limit" class="form-control" min="0" step="0.01" value="{{ old('credit_limit', $account->credit_limit) }}"></div>
            <div class="sm:col-span-1"><label class="form-label">Payment terms</label>
                <input type="text" name="payment_terms" class="form-control" maxlength="120" placeholder="e.g. 50% advance, balance on delivery" value="{{ old('payment_terms', $account->payment_terms) }}"></div>
            <div class="sm:col-span-1"><label class="form-label">Credit days</label>
                <input type="number" name="payment_terms_days" class="form-control" min="0" max="365" placeholder="{{ config('erp.default_payment_terms_days') }}" value="{{ old('payment_terms_days', $account->payment_terms_days) }}">
                <p class="help">Sets invoice due dates</p></div>
            <div class="sm:col-span-2"><label class="form-label">Shipping state (if different)</label>
                <select name="shipping_state_id" class="form-control"><option value="">Same as billing</option>@foreach (\App\Models\State::options() as $st)<option value="{{ $st->id }}" @selected((int) old('shipping_state_id', $account->shipping_state_id) === $st->id)>{{ $st->name }}</option>@endforeach</select></div>
            @if ($account->exists && $account->possible_duplicate)
                <label class="form-check sm:col-span-6"><input type="hidden" name="possible_duplicate" value="1"><input type="checkbox" name="possible_duplicate" value="0"> Reviewed: this is not a duplicate (clear the flag)</label>
            @endif
            <label class="form-check sm:col-span-6"><input type="checkbox" name="state_override" value="1"> Allow a pincode that doesn't match the state (newly issued pincode)</label>
        </div>

        @unless ($account->exists)
            <div class="section-title">Primary contact</div>
            <div class="grid gap-4 sm:grid-cols-4">
                <div><label class="form-label">Name <span class="req">*</span></label><input type="text" name="contact_name" class="form-control" required maxlength="120" value="{{ old('contact_name') }}"></div>
                <div><label class="form-label">Mobile</label><input type="tel" name="contact_mobile" class="form-control" maxlength="20" value="{{ old('contact_mobile') }}"></div>
                <div><label class="form-label">Email</label><input type="email" name="contact_email" class="form-control" maxlength="150" value="{{ old('contact_email') }}"></div>
                <div><label class="form-label">Designation</label><input type="text" name="contact_designation" class="form-control" maxlength="100" value="{{ old('contact_designation') }}"></div>
            </div>
        @endunless

        <div class="flex gap-2"><button class="btn btn-primary"><x-admin.icon name="check" /> Save</button></div>
    </form>
@endsection
