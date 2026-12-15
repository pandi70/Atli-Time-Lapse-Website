@extends('admin.layouts.app')

@section('title', 'CRM Settings')

@php
    $days = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
    $workDays = old('work_days', $crmSettings->work_days ?? [1, 2, 3, 4, 5, 6]);
@endphp

@section('content')
    <x-admin.index-header icon="cog" title="CRM Settings" subtitle="SLA rules, seller details printed on quotes, standard terms and email routing. Central Admin only; every change is audited." />

    <div class="grid gap-2 mb-4 sm:grid-cols-3">
        <div class="crm-alert {{ $apiConfigured ? 'blue' : 'amber' }}" style="margin:0"><x-admin.icon name="key" />
            <div>Website API: {{ $apiConfigured ? 'configured' : 'set CRM_API_KEY and CRM_API_SECRET in .env' }}</div></div>
        <div class="crm-alert {{ $imapConfigured ? 'blue' : 'amber' }}" style="margin:0"><x-admin.icon name="envelope-open" />
            <div>Inbound email sync: {{ $imapConfigured ? 'IMAP configured' : 'set CRM_IMAP_* in .env (or use the inbound webhook)' }}</div></div>
        <div class="crm-alert {{ $pincodeCount ? 'blue' : 'amber' }}" style="margin:0"><x-admin.icon name="map" />
            <div>Pincode master: {{ number_format($pincodeCount) }} rows{{ $pincodeCount ? '' : ' (India Post zone check is used until you import the master)' }}</div></div>
    </div>

    <form method="POST" action="{{ route('admin.crm.settings.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="clock" /> SLA</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-2"><label class="form-label">Quote response SLA (hours)</label>
                    <input type="number" name="quote_sla_hours" class="form-control" min="1" max="720" required value="{{ old('quote_sla_hours', $crmSettings->quote_sla_hours) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Post-quote follow-up SLA (hours)</label>
                    <input type="number" name="follow_up_sla_hours" class="form-control" min="1" required value="{{ old('follow_up_sla_hours', $crmSettings->follow_up_sla_hours) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Revision SLA (hours)</label>
                    <input type="number" name="revision_sla_hours" class="form-control" min="1" required value="{{ old('revision_sla_hours', $crmSettings->revision_sla_hours) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Clock mode</label>
                    <select name="sla_mode" class="form-control">
                        <option value="business" @selected(old('sla_mode', $crmSettings->sla_mode) === 'business')>Business hours (IST, holidays excluded)</option>
                        <option value="calendar" @selected(old('sla_mode', $crmSettings->sla_mode) === 'calendar')>24×7 calendar hours</option>
                    </select></div>
                <div class="sm:col-span-1"><label class="form-label">Day starts</label>
                    <input type="time" name="work_start" class="form-control" required value="{{ old('work_start', $crmSettings->work_start) }}"></div>
                <div class="sm:col-span-1"><label class="form-label">Day ends</label>
                    <input type="time" name="work_end" class="form-control" required value="{{ old('work_end', $crmSettings->work_end) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Working days</label>
                    <div class="flex flex-wrap gap-2">@foreach ($days as $n => $d)<label class="form-check"><input type="checkbox" name="work_days[]" value="{{ $n }}" @checked(in_array($n, $workDays))> {{ $d }}</label>@endforeach</div></div>
                <div class="sm:col-span-1"><label class="form-label">Amber at (%)</label>
                    <input type="number" name="warning_pct" class="form-control" min="1" max="99" required value="{{ old('warning_pct', $crmSettings->warning_pct) }}"></div>
                <div class="sm:col-span-1"><label class="form-label">Red at (%)</label>
                    <input type="number" name="breach_pct" class="form-control" min="50" max="300" required value="{{ old('breach_pct', $crmSettings->breach_pct) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Approval SLA (hours, Phase 2)</label>
                    <input type="number" name="approval_sla_hours" class="form-control" min="1" required value="{{ old('approval_sla_hours', $crmSettings->approval_sla_hours) }}"></div>
                <label class="form-check sm:col-span-2"><input type="checkbox" name="breach_digest_enabled" value="1" @checked(old('breach_digest_enabled', $crmSettings->breach_digest_enabled))> Daily 9:00 IST digest of breaches and follow-ups</label>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="building-office" /> Seller details on quotes</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-3"><label class="form-label">Legal name *</label>
                    <input type="text" name="seller_legal_name" class="form-control" required maxlength="150" value="{{ old('seller_legal_name', $crmSettings->seller_legal_name) }}"></div>
                <div class="sm:col-span-1"><label class="form-label">GSTIN</label>
                    <input type="text" name="seller_gstin" class="form-control uppercase" maxlength="15" value="{{ old('seller_gstin', $crmSettings->seller_gstin) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Billing state (decides CGST+SGST vs IGST) *</label>
                    <select name="seller_state_id" class="form-control" required>
                        @foreach ($states as $s)<option value="{{ $s->id }}" @selected(old('seller_state_id', $crmSettings->seller_state_id) == $s->id)>{{ $s->name }} ({{ $s->gst_code }})</option>@endforeach
                    </select></div>
                <div class="sm:col-span-3"><label class="form-label">Address</label>
                    <textarea name="seller_address" rows="3" class="form-control" maxlength="1000">{{ old('seller_address', $crmSettings->seller_address) }}</textarea></div>
                <div class="sm:col-span-3"><label class="form-label">Bank details (NEFT/RTGS)</label>
                    <textarea name="bank_details" rows="3" class="form-control" maxlength="1000" placeholder="Bank, A/c name, A/c no., IFSC, branch">{{ old('bank_details', $crmSettings->bank_details) }}</textarea></div>
                <div class="sm:col-span-2"><label class="form-label">Signatory name</label>
                    <input type="text" name="signatory_name" class="form-control" maxlength="120" value="{{ old('signatory_name', $crmSettings->signatory_name) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Signatory designation</label>
                    <input type="text" name="signatory_designation" class="form-control" maxlength="120" value="{{ old('signatory_designation', $crmSettings->signatory_designation) }}"></div>
                <div class="sm:col-span-2"><label class="form-label">Quote validity (days)</label>
                    <input type="number" name="quote_validity_days" class="form-control" min="1" max="365" required value="{{ old('quote_validity_days', $crmSettings->quote_validity_days) }}"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="document-text" /> Standard terms & conditions</h2></div>
            <div class="card-body">
                <textarea name="standard_terms" rows="12" class="form-control mail-body" required maxlength="20000">{{ old('standard_terms', $crmSettings->standard_terms) }}</textarea>
                <p class="help mt-1">Quotes whose T&Cs differ from this text (ignoring whitespace) are flagged Non-Standard.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="envelope" /> Email routing</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <div><label class="form-label">Internal alert emails</label>
                    <input type="text" name="internal_alert_emails" class="form-control" maxlength="500" placeholder="sales@…, owner@…" value="{{ old('internal_alert_emails', $crmSettings->internal_alert_emails) }}">
                    <p class="help">New-lead alerts, delivery failures, digest. Comma-separated.</p></div>
                <div><label class="form-label">Quotes mailbox (Reply-To)</label>
                    <input type="email" name="quotes_email" class="form-control" maxlength="150" placeholder="quotes@atli.in" value="{{ old('quotes_email', $crmSettings->quotes_email) }}">
                    <p class="help">Replies go to quotes+rfq…@ this mailbox; it must accept plus-addressing.</p></div>
                <div><label class="form-label">Central BCC on every quote</label>
                    <input type="email" name="central_bcc_email" class="form-control" maxlength="150" value="{{ old('central_bcc_email', $crmSettings->central_bcc_email) }}"></div>
            </div>
        </div>

        <button class="btn btn-primary"><x-admin.icon name="check" /> Save settings</button>
    </form>

    <div class="grid-2 mt-4">
        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="calendar" /> Holidays (paused in business-hours mode)</h2></div>
            <div class="card-body space-y-2 small">
                @foreach ($holidays as $h)
                    <div class="flex justify-between items-center">
                        <span>{{ $h->date->format('D, d M Y') }} — {{ $h->name }}</span>
                        <form method="POST" action="{{ route('admin.crm.settings.holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm"><x-admin.icon name="trash" /></button></form>
                    </div>
                @endforeach
                <form method="POST" action="{{ route('admin.crm.settings.holidays.store') }}" class="flex gap-2">
                    @csrf
                    <input type="date" name="date" class="form-control" required>
                    <input type="text" name="name" class="form-control" required maxlength="120" placeholder="e.g. Pongal">
                    <button class="btn btn-light btn-sm"><x-admin.icon name="plus" /></button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="document-text" /> Company brochures (attached to every quote)</h2></div>
            <div class="card-body space-y-2 small">
                @foreach ($crmSettings->global_brochures ?? [] as $i => $b)
                    <div class="flex justify-between items-center">
                        <span>{{ $b['name'] }}</span>
                        <form method="POST" action="{{ route('admin.crm.settings.brochures.destroy', $i) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm"><x-admin.icon name="trash" /></button></form>
                    </div>
                @endforeach
                <form method="POST" action="{{ route('admin.crm.settings.brochures.store') }}" enctype="multipart/form-data" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" class="form-control" required maxlength="120" placeholder="Name">
                    <input type="file" name="file" accept="application/pdf" class="form-control" required>
                    <button class="btn btn-light btn-sm"><x-admin.icon name="plus" /></button>
                </form>
                <p class="help">PDF only, max 5 MB. Product datasheets are managed on each product.</p>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h2><x-admin.icon name="map" /> Import pincode master</h2></div>
        <div class="card-body small space-y-2">
            <p>Upload the India Post “All India Pincode Directory” CSV from data.gov.in (columns: officename, pincode, district, statename). This enables exact state and city auto-fill and pincode ⇄ state checks.</p>
            <form method="POST" action="{{ route('admin.crm.settings.pincodes.import') }}" enctype="multipart/form-data" class="flex gap-2">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv" class="form-control" required style="width:auto">
                <button class="btn btn-light btn-sm"><x-admin.icon name="arrow-down-tray" /> Import</button>
            </form>
        </div>
    </div>
@endsection
