@extends('admin.layouts.app')

@section('title', 'New Lead')

@php
    use App\Support\Crm\Pipeline;
    $oldItems = old('items', [['product_id' => '', 'quantity' => 1, 'needs_solar' => 0]]);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="plus" class="head-icon" /> New Lead</h1>
            <p class="page-sub">For enquiries by phone, WhatsApp, email, referral or walk-in. The same validation as the website applies.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.leads.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>
        </div>
    </div>

    @if ($fromEmail)
        <div class="crm-alert purple">
            <x-admin.icon name="envelope-open" />
            <div>Creating a lead from the unmatched email <strong>“{{ $fromEmail->subject }}”</strong> from {{ $fromEmail->from_email }}. The email will be attached to the new lead.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.crm.leads.store') }}" class="space-y-4" id="leadForm">
        @csrf
        @if ($fromEmail)<input type="hidden" name="from_email" value="{{ $fromEmail->id }}">@endif

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="identification" /> Source & contact</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-2">
                    <label class="form-label" for="lead_source">Lead source <span class="req">*</span></label>
                    <select name="lead_source" id="lead_source" class="form-control" required>
                        @foreach (Pipeline::MANUAL_SOURCES as $source)
                            <option value="{{ $source }}" @selected(old('lead_source', $fromEmail ? 'email' : 'phone') === $source)>{{ Pipeline::SOURCES[$source] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 ac-wrap" data-customer-lookup="{{ route('admin.crm.leads.customer-lookup') }}">
                    <label class="form-label" for="c_name">Contact name <span class="req">*</span></label>
                    <input type="text" name="contact[full_name]" id="c_name" class="form-control" maxlength="120" required autocomplete="off"
                        role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="customerList"
                        placeholder="Type a name, company, mobile or email" value="{{ old('contact.full_name', $fromEmail?->from_name) }}">
                    <div class="ac-list" id="customerList" role="listbox" hidden></div>
                    <p class="help" id="customerNote">Start typing to pick an existing customer, or enter a new one.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="c_designation">Designation</label>
                    <input type="text" name="contact[designation]" id="c_designation" class="form-control" maxlength="100" placeholder="e.g. Project Manager" value="{{ old('contact.designation') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="c_mobile">Mobile <span class="req">*</span></label>
                    <div class="input-group"><span class="input-addon">+91</span>
                        <input type="tel" name="contact[mobile]" id="c_mobile" class="form-control input-bare" maxlength="20" required inputmode="numeric" placeholder="98401 23456" value="{{ old('contact.mobile') }}">
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="c_email">Email <span class="req">*</span></label>
                    <input type="email" name="contact[email]" id="c_email" class="form-control" maxlength="150" required value="{{ old('contact.email', $fromEmail?->from_email) }}">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="building-office" /> Company & site location</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-4">
                    <label class="form-label" for="co_name">Company / builder name <span class="req">*</span></label>
                    <input type="text" name="company[name]" id="co_name" class="form-control" maxlength="150" required value="{{ old('company.name') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="co_gstin">GSTIN</label>
                    <input type="text" name="company[gstin]" id="co_gstin" class="form-control uppercase" maxlength="15" placeholder="33AABCA1234F1Z5" value="{{ old('company.gstin') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="pincode">Pincode <span class="req">*</span></label>
                    <input type="text" name="location[pincode]" id="pincode" class="form-control" maxlength="6" inputmode="numeric" required pattern="[1-9][0-9]{5}" value="{{ old('location.pincode') }}" data-pincode-lookup>
                    <p class="help" id="pincodeHint">State and city fill in automatically.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="state_id">State <span class="req">*</span></label>
                    <select name="location[state_id]" id="state_id" class="form-control" required>
                        <option value="">Select state</option>
                        @foreach ($states as $state)
                            <option value="{{ $state->id }}" @selected(old('location.state_id') == $state->id)>{{ $state->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="city">City / district <span class="req">*</span></label>
                    <input type="text" name="location[city]" id="city" class="form-control" maxlength="120" required value="{{ old('location.city') }}">
                </div>
                @role('central_admin')
                    <label class="form-check sm:col-span-6">
                        <input type="checkbox" name="state_override" value="1" @checked(old('state_override'))>
                        Admin override: allow a state that does not match the pincode (e.g. a newly issued pincode)
                    </label>
                @endrole
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><x-admin.icon name="camera" /> Camera models & accessories</h2>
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
                        <input type="number" name="items[{{ $i }}][quantity]" class="form-control sm:col-span-2" min="1" max="10000" value="{{ $item['quantity'] ?? 1 }}" required title="Quantity">
                        <label class="form-check sm:col-span-3">
                            <input type="hidden" name="items[{{ $i }}][needs_solar]" value="0">
                            <input type="checkbox" name="items[{{ $i }}][needs_solar]" value="1" @checked($item['needs_solar'] ?? false)> Needs solar kit
                        </label>
                        <button type="button" class="btn btn-light btn-sm sm:col-span-1" data-remove-item title="Remove"><x-admin.icon name="trash" /></button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="chat-bubble-bottom-center-text" /> Project notes</h2></div>
            <div class="card-body space-y-3">
                <textarea name="project_notes" rows="4" maxlength="2000" class="form-control" placeholder="Site, power, network, timeline…">{{ old('project_notes', $fromEmail ? Str::limit($fromEmail->body_text, 1900) : '') }}</textarea>
                <label class="form-check">
                    <input type="hidden" name="send_acknowledgement" value="0">
                    <input type="checkbox" name="send_acknowledgement" value="1" @checked(old('send_acknowledgement', 1))>
                    Email the customer an acknowledgement with the reference number
                </label>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Create lead</button>
            <a href="{{ route('admin.crm.leads.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    @include('admin.crm.partials.lead-form-script')
@endpush
