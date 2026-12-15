@extends('admin.layouts.app')

@section('title', $lead->reference)

@php
    use App\Models\LeadActivity;
    use App\Support\Crm\India;
    use App\Support\Crm\Pipeline;
    use App\Support\Crm\Priority;
    $tz = config('crm.display_timezone');
    $canUpdate = auth()->user()->can('leads.update');
    $sentQuotes = $lead->quotes->whereIn('status', ['sent', 'superseded']);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>
                <x-admin.icon name="clipboard" class="head-icon" />
                {{ $lead->reference }}
                <x-crm.stage :stage="$lead->stage" />
                <x-crm.sla :sla="$sla" :compact="true" />
            </h1>
            <p class="page-sub">
                {{ $lead->company_name ?: $lead->contact_name }} · {{ $lead->sourceLabel() }} · received {{ India::ist($lead->created_at) }} IST
                · <span class="badge {{ Priority::TIERS[$tier][1] }}">{{ Priority::TIERS[$tier][0] }}</span>
            </p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.crm.leads.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Leads</a>
            @if ($lead->mobile)
                <a href="tel:+91{{ $lead->mobile }}" class="btn btn-light" title="Call"><x-admin.icon name="phone" /></a>
                <a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener" class="btn btn-light" title="WhatsApp (pre-filled with {{ $lead->reference }})" style="color:#16a34a"><x-admin.icon name="whatsapp" /></a>
            @endif
            @if ($canUpdate && $lead->email)
                <button type="button" class="btn btn-light" data-modal-open="emailModal"><x-admin.icon name="envelope" /> Email</button>
            @endif
            @if ($canUpdate && ! $lead->isClosed())
                <a href="{{ route('admin.crm.leads.edit', $lead) }}" class="btn btn-light"><x-admin.icon name="pencil" /> Edit</a>
            @endif
            @can('quotes.edit')
                @if (! $lead->isClosed())
                    <form method="POST" action="{{ route('admin.crm.quotes.store', $lead) }}" class="inline">
                        @csrf
                        <button type="submit" class="btn btn-primary"><x-admin.icon name="document-currency" />
                            {{ $draft ? 'Continue draft '.$draft->label() : ($activeQuote ? 'Revise quote' : 'Respond / Create Quote') }}</button>
                    </form>
                @endif
            @endcan
            @can('po.upload')
                @if ($sentQuotes->isNotEmpty() && ! $lead->isClosed())
                    <a href="{{ route('admin.crm.purchase-orders.create', $lead) }}" class="btn btn-accent"><x-admin.icon name="document-check" /> Mark Order Won / Upload PO</a>
                @endif
            @endcan
        </div>
    </div>

    {{-- Alerts --}}
    @if ($lead->email_failed_at)
        <div class="crm-alert red">
            <x-admin.icon name="exclamation-triangle" />
            <div class="grow"><strong>Email delivery problem</strong> ({{ India::ist($lead->email_failed_at) }}): {{ $lead->email_failed_reason }}
                <div class="small">Follow up by phone or WhatsApp, or correct the email address.</div></div>
            @if ($canUpdate)
                <form method="POST" action="{{ route('admin.crm.leads.dismiss-alert', $lead) }}">@csrf<button class="btn btn-light btn-sm">Dismiss</button></form>
            @endif
        </div>
    @endif
    @if ($lead->unread_reply_at)
        <div class="crm-alert purple">
            <x-admin.icon name="envelope-open" />
            <div class="grow"><strong>Unread customer reply</strong> since {{ India::ist($lead->unread_reply_at) }}. See the timeline below.</div>
            @if ($canUpdate)
                <form method="POST" action="{{ route('admin.crm.leads.read', $lead) }}">@csrf<button class="btn btn-light btn-sm"><x-admin.icon name="check" /> Mark handled</button></form>
            @endif
        </div>
    @endif
    @if ($lead->is_incomplete)
        <div class="crm-alert amber">
            <x-admin.icon name="information-circle" />
            <div class="grow"><strong>Incomplete qualification.</strong> Add the product, state and pincode before creating a quote.</div>
            @if ($canUpdate)<a href="{{ route('admin.crm.leads.edit', $lead) }}" class="btn btn-light btn-sm">Complete now</a>@endif
        </div>
    @endif
    @if ($lead->possible_duplicate)
        <div class="crm-alert amber">
            <x-admin.icon name="user-group" />
            <div class="grow"><strong>Possible duplicate — review required.</strong> This contact's mobile or email also exists under another customer.</div>
            @if ($lead->account)<a href="{{ route('admin.crm.accounts.show', $lead->account) }}" class="btn btn-light btn-sm">Review customer</a>@endif
        </div>
    @endif
    @if ($activeQuote?->hasDeviation())
        <div class="crm-alert red">
            <x-admin.icon name="flag" />
            <div class="grow"><strong>Non-standard quote {{ $activeQuote->label() }}:</strong>
                {{ collect([$activeQuote->is_non_standard_terms ? 'edited T&Cs' : null, $activeQuote->is_below_floor_price ? 'price below floor' : null, $activeQuote->has_zero_price ? 'zero price / 100% discount' : null])->filter()->implode(', ') }}.
                @if ($activeQuote->deviation_confirmed_note) <span class="small">Sender's note: {{ $activeQuote->deviation_confirmed_note }}</span>@endif
            </div>
            <a href="{{ route('admin.crm.quotes.show', $activeQuote) }}" class="btn btn-light btn-sm">View diff</a>
        </div>
    @endif
    @if ($missingPamphlets && ! $lead->isClosed())
        <div class="crm-alert blue">
            <x-admin.icon name="information-circle" />
            <div>No standard pamphlet configured for {{ implode(', ', $missingPamphlets) }}. Quotes can still be sent.</div>
        </div>
    @endif

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="identification" /> Enquiry</h2></div>
                <dl class="detail-list">
                    @foreach ([
                        'Contact' => $lead->contact_name.($lead->designation ? ' — '.$lead->designation : ''),
                        'Company' => $lead->company_name,
                        'Mobile' => $lead->mobile ? '+91 '.$lead->mobile : null,
                        'Email' => $lead->email,
                        'GSTIN' => $lead->gstin,
                        'Location' => collect([$lead->city, $lead->state?->name, $lead->pincode])->filter()->implode(', '),
                        'Estimated value' => India::money($lead->estimated_value),
                        'Owner' => ($lead->assignedUser?->name ?? 'Central Admin').($lead->distributor ? ' · '.$lead->distributor->company_name : ''),
                    ] as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{!! filled($value) ? e($value) : '<span class="muted">—</span>' !!}</dd></div>
                    @endforeach
                </dl>
                @if ($lead->items->isNotEmpty())
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Model</th><th>Qty</th><th>Solar</th><th class="num">List price</th></tr></thead>
                            <tbody>
                                @foreach ($lead->items as $item)
                                    <tr>
                                        <td>{{ $item->product?->name ?? $item->sku_code }} <span class="muted small">{{ $item->sku_code }}</span></td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{!! $item->needs_solar ? '<span class="badge badge-yellow">Solar</span>' : '—' !!}</td>
                                        <td class="num">{{ $item->product ? India::money($item->product->listPrice()) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($lead->project_notes)
                    <div class="card-body message-body" style="border-top:1px solid var(--border)">{{ $lead->project_notes }}</div>
                @endif
                @if ($lead->tracking)
                    <div class="card-body small muted" style="border-top:1px solid var(--border)">
                        @foreach (array_filter($lead->tracking) as $k => $v) <span class="mr-3">{{ $k }}: {{ $v }}</span> @endforeach
                    </div>
                @endif
            </div>

            {{-- Quotes --}}
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="document-currency" /> Quotes</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Quote</th><th>Status</th><th>Issued</th><th>Valid until</th><th class="num">Grand total</th><th>Flags</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($lead->quotes as $quote)
                                <tr>
                                    <td class="nowrap"><a class="link" href="{{ route($quote->isDraft() ? 'admin.crm.quotes.edit' : 'admin.crm.quotes.show', $quote) }}">{{ $quote->label() }}</a>
                                        @if ($quote->is_active)<span class="badge badge-green">Active</span>@endif</td>
                                    <td><span class="badge {{ $quote->statusColor() }}">{{ $quote->statusLabel() }}</span>
                                        @if ($quote->approval_status === 'pending_approval')<span class="badge badge-purple">Pending approval</span>@endif</td>
                                    <td class="small">{{ $quote->sent_at ? India::ist($quote->sent_at, 'd M Y') : '—' }}</td>
                                    <td class="small {{ $quote->isExpired() && $quote->status === 'sent' ? 'text-red-600' : '' }}">{{ $quote->valid_until->format('d M Y') }}</td>
                                    <td class="num">{{ India::money($quote->grand_total) }}</td>
                                    <td>
                                        @if ($quote->is_non_standard_terms)<span class="badge badge-red">T&C edited</span>@endif
                                        @if ($quote->is_below_floor_price)<span class="badge badge-red">Below floor</span>@endif
                                        @if ($quote->has_zero_price)<span class="badge badge-red">Zero price</span>@endif
                                    </td>
                                    <td class="nowrap" style="text-align:right">
                                        <a href="{{ route('admin.crm.quotes.pdf', $quote) }}" target="_blank" class="btn btn-light btn-sm" title="PDF"><x-admin.icon name="printer" /></a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="empty"><x-admin.icon name="document-currency" />No quote yet. Use “Respond / Create Quote”.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($lead->purchaseOrders->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="document-check" /> Purchase orders</h2></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>PO number</th><th>Date</th><th>Quote</th><th class="num">PO value</th><th class="num">Variance</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($lead->purchaseOrders as $po)
                                    <tr>
                                        <td>{{ $po->po_number }}</td>
                                        <td>{{ $po->po_date->format('d M Y') }}</td>
                                        <td>{{ $po->quote->label() }}</td>
                                        <td class="num">{{ India::money($po->po_value) }}</td>
                                        <td class="num {{ abs((float) $po->variance) > 5 ? 'text-red-600' : '' }}" title="{{ $po->variance_note }}">{{ India::money($po->variance) }}</td>
                                        <td style="text-align:right" class="nowrap"><a href="{{ route('admin.crm.purchase-orders.file', $po) }}" target="_blank" class="btn btn-light btn-sm"><x-admin.icon name="eye" /> File</a>
                                            @if ($po->salesOrder)
                                                @can('erp.view')<a href="{{ route('admin.erp.sales-orders.show', $po->salesOrder) }}" class="btn btn-light btn-sm"><x-admin.icon name="fa-file-signature" /> {{ $po->salesOrder->so_number }}</a>@endcan
                                            @else
                                                @can('orders.manage')
                                                    <form method="POST" action="{{ route('admin.erp.sales-orders.store', $po) }}" class="inline">@csrf<button class="btn btn-primary btn-sm"><x-admin.icon name="plus" /> Sales order</button></form>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Timeline --}}
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="clock" /> Timeline</h2><span class="muted small">IST</span></div>
                <div class="timeline">
                    @forelse ($lead->activities as $activity)
                        <div class="tl-item">
                            <span class="tl-icon" style="--c: {{ $activity->typeColor() }}"><i class="{{ $activity->type === 'whatsapp' ? 'fab' : 'fas' }} {{ $activity->typeIcon() }}"></i></span>
                            <div>
                                <div class="tl-title">
                                    {{ $activity->typeLabel() }}@if ($activity->outcome): {{ $activity->outcome }}@endif
                                    @if ($id = $activity->meta['lead_email_id'] ?? null)
                                        <a href="{{ route('admin.crm.emails.show', $id) }}" class="link small">view email</a>
                                        @php $em = $lead->emails->firstWhere('id', $id); @endphp
                                        @if ($em && $em->direction === 'out')<span class="badge {{ $em->statusColor() }}">{{ ucfirst($em->status) }}</span>@endif
                                    @endif
                                </div>
                                <div class="tl-meta">{{ India::ist($activity->occurred_at) }} · {{ $activity->user?->name ?? 'System' }}
                                    @if ($activity->next_follow_up_at) · next follow-up {{ India::ist($activity->next_follow_up_at) }}@endif</div>
                                @if ($activity->body)<div class="tl-body">{{ $activity->body }}</div>@endif
                            </div>
                        </div>
                    @empty
                        <div class="empty">No activity yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            {{-- Stage --}}
            @if ($canUpdate && $nextStages)
                <form method="POST" action="{{ route('admin.crm.leads.stage', $lead) }}" class="card" id="stageForm">
                    @csrf
                    <div class="card-header"><h2><x-admin.icon name="arrows" /> Move stage</h2></div>
                    <div class="card-body space-y-3">
                        <select name="stage" class="form-control" required id="stageSelect">
                            <option value="">Choose next stage…</option>
                            @foreach ($nextStages as $stage)
                                <option value="{{ $stage }}">{{ Pipeline::isReopen($lead->stage, $stage) ? 'Reopen → ' : '' }}{{ Pipeline::label($stage) }}</option>
                            @endforeach
                        </select>
                        <div data-show-for="{{ Pipeline::ON_HOLD }}" hidden>
                            <label class="form-label">Re-engagement date <span class="req">*</span></label>
                            <input type="date" name="re_engagement_date" class="form-control" min="{{ today($tz)->toDateString() }}">
                        </div>
                        <div data-show-for="{{ Pipeline::VERBAL }}" hidden>
                            <label class="form-label">PO follow-up date <span class="req">*</span></label>
                            <input type="date" name="po_follow_up_date" class="form-control" value="{{ today($tz)->addDays(3)->toDateString() }}">
                        </div>
                        <div data-show-for="{{ Pipeline::LOST }}" hidden class="space-y-2">
                            <label class="form-label">Loss reason <span class="req">*</span></label>
                            <select name="loss_reason" class="form-control">
                                <option value="">Select…</option>
                                @foreach (Pipeline::LOSS_REASONS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                            <textarea name="loss_remarks" rows="2" class="form-control" maxlength="1000" placeholder="Remarks (competitor, price, etc.)"></textarea>
                        </div>
                        <div data-show-for="{{ implode(',', Pipeline::REOPEN[$lead->stage] ?? []) }}" hidden>
                            <label class="form-label">Reason for reopening <span class="req">*</span></label>
                            <textarea name="reason" rows="2" class="form-control" maxlength="1000" placeholder="Recorded in the audit log"></textarea>
                        </div>
                        <textarea name="remarks" rows="2" class="form-control" maxlength="1000" placeholder="Remarks (optional)"></textarea>
                        <button type="submit" class="btn btn-primary w-full"><x-admin.icon name="check" /> Update stage</button>
                        @if (! $lead->isClosed())
                            <p class="help">Quote Sent and Order Won are set automatically when you send a quote or upload a PO.</p>
                        @endif
                    </div>
                </form>
            @endif

            {{-- SLA --}}
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="clock" /> SLA & follow-up</h2></div>
                <div class="card-body space-y-3 small">
                    @if ($sla->status !== 'none')
                        <div class="flex justify-between"><span>{{ $sla->kindLabel() }}</span><x-crm.sla :sla="$sla" /></div>
                        @if ($sla->limitMinutes)
                            <div class="muted">{{ India::duration($sla->elapsedMinutes) }} used of {{ India::duration($sla->limitMinutes) }} ({{ $sla->percent() }}%){{ $lead->sla_started_at ? ' · started '.India::ist($lead->sla_started_at) : '' }}</div>
                        @endif
                    @else
                        <div class="muted">No SLA clock in this stage.</div>
                    @endif
                    @if ($lead->re_engagement_date)<div>Re-engage on <strong>{{ $lead->re_engagement_date->format('d M Y') }}</strong></div>@endif
                    @if ($lead->po_follow_up_date && $lead->stage === Pipeline::VERBAL)<div>PO follow-up <strong>{{ $lead->po_follow_up_date->format('d M Y') }}</strong></div>@endif
                    @if ($lead->first_response_at)<div class="muted">First response {{ India::ist($lead->first_response_at) }}</div>@endif
                    @if ($lead->loss_reason)<div>Lost: <strong>{{ Pipeline::LOSS_REASONS[$lead->loss_reason] ?? $lead->loss_reason }}</strong>@if ($lead->loss_remarks) — {{ $lead->loss_remarks }}@endif</div>@endif

                    @if ($canUpdate && ! $lead->isClosed())
                        <form method="POST" action="{{ route('admin.crm.leads.follow-up', $lead) }}" class="flex gap-2 items-end">
                            @csrf
                            <div class="grow">
                                <label class="form-label">Next follow-up (IST)</label>
                                <input type="datetime-local" name="next_follow_up_at" class="form-control" value="{{ $lead->next_follow_up_at?->copy()->setTimezone($tz)->format('Y-m-d\TH:i') }}">
                            </div>
                            <button class="btn btn-light">Set</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Log activity --}}
            @if ($canUpdate)
                <form method="POST" action="{{ route('admin.crm.leads.activities.store', $lead) }}" class="card">
                    @csrf
                    <div class="card-header"><h2><x-admin.icon name="pencil-square" /> Log activity</h2></div>
                    <div class="card-body space-y-3">
                        <div class="grid grid-cols-2 gap-2">
                            <select name="type" class="form-control" required>
                                @foreach (LeadActivity::MANUAL_TYPES as $key => [$label])<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                @if (in_array($lead->stage, [Pipeline::NEW_RFQ, Pipeline::UNDER_REVIEW], true))
                                    <option value="info_requested">Awaiting customer info (pause SLA)</option>
                                @endif
                            </select>
                            <input type="datetime-local" name="occurred_at" class="form-control" value="{{ now($tz)->format('Y-m-d\TH:i') }}" title="When">
                        </div>
                        <input type="text" name="outcome" class="form-control" maxlength="150" placeholder="Outcome, e.g. Asked for revised price">
                        <textarea name="body" rows="3" class="form-control" maxlength="5000" placeholder="Notes"></textarea>
                        <div>
                            <label class="form-label">Next follow-up (optional)</label>
                            <input type="datetime-local" name="next_follow_up_at" class="form-control">
                        </div>
                        <button class="btn btn-primary w-full"><x-admin.icon name="check" /> Save activity</button>
                    </div>
                </form>
            @endif

            {{-- WhatsApp Business API (§5.7 optional module) --}}
            @if ($whatsapp['enabled'])
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="whatsapp" style="color:#16a34a" /> WhatsApp</h2>
                        <span class="small muted">{{ $whatsapp['windowOpen'] ? '24-h reply window open' : 'templates only' }}</span></div>
                    <div class="card-body small space-y-2">
                        <div class="max-h-64 overflow-auto space-y-1">
                            @forelse ($whatsapp['messages'] as $m)
                                <div class="{{ $m->isInbound() ? '' : 'text-right' }}">
                                    <span class="inline-block rounded px-2 py-1" style="background: {{ $m->isInbound() ? '#f3f4f6' : '#dcfce7' }}">{{ $m->body }}</span>
                                    <div class="muted" style="font-size:.7rem">{{ India::ist($m->created_at) }}@unless ($m->isInbound()) · <span class="badge {{ $m->statusColor() }}">{{ $m->status }}</span>@endunless
                                        @if ($m->error)<span class="text-red-600">{{ $m->error }}</span>@endif</div>
                                </div>
                            @empty
                                <p class="muted">No WhatsApp messages yet.</p>
                            @endforelse
                        </div>
                        @can('whatsapp.send')
                            @if ($whatsapp['number'])
                                <form method="POST" action="{{ route('admin.crm.leads.whatsapp.send', $lead) }}" class="space-y-2 border-t pt-2">@csrf
                                    @if ($whatsapp['windowOpen'])
                                        <textarea name="text" rows="2" class="form-control" maxlength="4000" placeholder="Reply to the customer"></textarea>
                                        <button name="mode" value="text" class="btn btn-primary btn-sm">Send reply</button>
                                    @endif
                                    <div class="flex flex-wrap gap-1">
                                        @if ($activeQuote && $activeQuote->pdf_path)<button name="mode" value="quote_pdf" class="btn btn-light btn-sm">Send quote PDF</button>
                                            <button name="mode" value="po_reminder" class="btn btn-light btn-sm">PO reminder</button>@endif
                                        <button name="mode" value="rfq_ack" class="btn btn-light btn-sm">RFQ acknowledgement</button>
                                    </div>
                                    @error('whatsapp')<p class="text-red-600">{{ $message }}</p>@enderror
                                    @error('text')<p class="text-red-600">{{ $message }}</p>@enderror
                                </form>
                            @else
                                <p class="muted">No valid Indian mobile on this lead.</p>
                            @endif
                        @endcan
                    </div>
                </div>
            @endif

            {{-- Customer --}}
            @if ($lead->account)
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="building-office" /> Customer</h2>
                        <span class="badge {{ $lead->account->status === 'active_customer' ? 'badge-green' : 'badge-gray' }}">{{ \App\Models\Account::STATUSES[$lead->account->status] ?? $lead->account->status }}</span></div>
                    <div class="card-body small space-y-2">
                        <a class="link font-semibold" href="{{ route('admin.crm.accounts.show', $lead->account) }}">{{ $lead->account->name }}</a>
                        @if ($lead->account->gstin)<div class="muted">GSTIN {{ $lead->account->gstin }}</div>@endif
                        @foreach ($lead->account->contacts->take(5) as $contact)
                            <div>{{ $contact->name }} @if ($contact->is_primary)<span class="badge badge-blue">Primary</span>@endif
                                <div class="muted">{{ $contact->designation }} {{ $contact->mobile }} {{ $contact->email }}</div></div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Assignment --}}
            @can('leads.reassign')
                <form method="POST" action="{{ route('admin.crm.leads.assign', $lead) }}" class="card">
                    @csrf
                    <div class="card-header"><h2><x-admin.icon name="users" /> Owner & territory</h2></div>
                    <div class="card-body space-y-2">
                        <select name="assigned_user_id" class="form-control">
                            <option value="">Central Admin (default)</option>
                            @foreach ($users as $u)<option value="{{ $u->id }}" @selected($lead->assigned_user_id === $u->id)>{{ $u->name }}</option>@endforeach
                        </select>
                        <select name="distributor_id" class="form-control">
                            <option value="">No distributor</option>
                            @foreach ($distributors as $d)<option value="{{ $d->id }}" @selected($lead->distributor_id === $d->id)>{{ $d->company_name }}</option>@endforeach
                        </select>
                        <input type="text" name="reason" class="form-control" maxlength="500" required placeholder="Reason for reassignment">
                        <button class="btn btn-light w-full">Reassign</button>
                    </div>
                </form>
            @endcan
        </div>
    </div>

    {{-- Email composer --}}
    @if ($canUpdate && $lead->email)
        <div class="modal" id="emailModal" role="dialog" aria-modal="true" hidden>
            <div class="modal-backdrop" data-modal-close></div>
            <form method="POST" action="{{ route('admin.crm.leads.emails.store', $lead) }}" enctype="multipart/form-data" class="modal-panel">
                @csrf
                <div class="modal-head">
                    <h2><x-admin.icon name="envelope" /> Email {{ $lead->contact_name }}</h2>
                    <button type="button" class="spec-remove" data-modal-close><x-admin.icon name="x-mark" /></button>
                </div>
                <div class="modal-body space-y-3">
                    <div class="mail-from"><x-admin.icon name="paper-airplane" /> Sent from the CRM mailbox. Replies thread back to {{ $lead->reference }} automatically.</div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label class="form-label">To</label><input type="email" name="to" class="form-control" required value="{{ $lead->email }}"></div>
                        <div><label class="form-label">CC</label><input type="text" name="cc" class="form-control" placeholder="Comma-separated"></div>
                    </div>
                    <div><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" required maxlength="250" value="Re: Your enquiry {{ $lead->reference }}"></div>
                    <div><label class="form-label">Message</label><textarea name="message" rows="10" class="form-control mail-body" required maxlength="10000">Dear {{ $lead->contact_name }},

Thank you for your enquiry {{ $lead->reference }}.



Regards,
{{ auth()->user()->name }}</textarea></div>
                    <div><label class="form-label">Attachments (PDF/JPG/PNG, max 10 MB each)</label><input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="form-control"></div>
                    @if (in_array($lead->stage, [Pipeline::NEW_RFQ, Pipeline::UNDER_REVIEW], true))
                        <label class="form-check"><input type="checkbox" name="awaiting_info" value="1"> This asks the customer for information: pause the quote SLA until they reply</label>
                    @endif
                </div>
                <div class="modal-foot">
                    <span class="help">BCC and threading are handled by the CRM.</span>
                    <button type="submit" class="btn btn-primary"><x-admin.icon name="paper-airplane" /> Send</button>
                </div>
            </form>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const select = document.getElementById('stageSelect');
    if (!select) return;
    const toggle = () => document.querySelectorAll('#stageForm [data-show-for]').forEach((el) => {
        el.hidden = !el.dataset.showFor.split(',').includes(select.value);
    });
    select.addEventListener('change', toggle);
    toggle();
})();
</script>
@endpush
