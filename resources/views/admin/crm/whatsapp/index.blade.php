@extends('admin.layouts.app')

@section('title', 'WhatsApp')

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="whatsapp" class="head-icon" /> WhatsApp Business</h1>
            <p class="page-sub">Optional module (SRS §5.7): approved template notifications and customer replies synced into the lead timeline.</p>
        </div>
    </div>

    @if (! $enabled)
        <div class="crm-alert amber">
            <x-admin.icon name="exclamation-triangle" />
            <div class="grow"><strong>Not active.</strong> Set <code>WHATSAPP_ENABLED=true</code>, <code>WHATSAPP_PHONE_NUMBER_ID</code> and <code>WHATSAPP_ACCESS_TOKEN</code> in <code>.env</code>
                (Meta Cloud API, or your BSP's Cloud API credentials). Until then the click-to-WhatsApp button and manual activity logging keep working.</div>
        </div>
    @endif

    <div class="detail-grid">
        <div>
            @can('emails.unmatched')
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="envelope-open" /> Unmatched replies</h2><span class="badge badge-purple">{{ $unmatched->count() }}</span></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>From</th><th>Message</th><th>Received</th><th>Link to lead</th></tr></thead>
                            <tbody>
                                @forelse ($unmatched as $m)
                                    <tr>
                                        <td class="nowrap">{{ $m->displayNumber() }}<div class="muted small">{{ $m->payload['profile_name'] ?? '' }}</div></td>
                                        <td class="small">{{ $m->body }}</td>
                                        <td class="small nowrap">{{ India::ist($m->created_at) }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.crm.whatsapp.link', $m) }}" class="flex gap-1">@csrf
                                                <input type="text" name="reference" class="form-control" placeholder="RFQ-2627-0001" required maxlength="40" style="max-width:150px">
                                                <button class="btn btn-light btn-sm">Link</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.crm.whatsapp.dismiss', $m) }}" class="mt-1">@csrf
                                                <button class="link small" onclick="return confirm('Dismiss this message?')">Dismiss</button></form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="muted">No unmatched WhatsApp messages.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @error('reference')<div class="card-body text-red-600 small">{{ $message }}</div>@enderror
                </div>
            @endcan

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="chat-bubble-left-right" /> Recent messages</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th></th><th>Lead</th><th>Message</th><th>Status</th><th>When</th></tr></thead>
                        <tbody>
                            @forelse ($messages as $m)
                                <tr>
                                    <td>{!! $m->isInbound() ? '<span class="badge badge-purple">In</span>' : '<span class="badge badge-gray">Out</span>' !!}</td>
                                    <td><a class="link" href="{{ route('admin.crm.leads.show', $m->lead) }}">{{ $m->lead->reference }}</a><div class="muted small">{{ $m->displayNumber() }}</div></td>
                                    <td class="small">{{ \Illuminate\Support\Str::limit($m->body, 140) }}@if ($m->media_name)<div class="muted">📄 {{ $m->media_name }}</div>@endif
                                        @if ($m->error)<div class="text-red-600">{{ $m->error }}</div>@endif</td>
                                    <td><span class="badge {{ $m->statusColor() }}">{{ ucfirst($m->status) }}</span></td>
                                    <td class="small nowrap">{{ India::ist($m->created_at) }}<div class="muted">{{ $m->user?->name }}</div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="muted">No messages yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-body">{{ $messages->links() }}</div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="cog" /> Configuration</h2></div>
                <div class="card-body small space-y-1">
                    <div>Module <span class="badge {{ $enabled ? 'badge-green' : 'badge-gray' }}">{{ $enabled ? 'Active' : 'Off' }}</span></div>
                    @foreach (['phone_number_id' => 'Phone number ID', 'access_token' => 'Access token', 'app_secret' => 'App secret (webhook signature)', 'verify_token' => 'Webhook verify token'] as $key => $label)
                        <div>{{ $label }}: {!! $config[$key] ? '<span class="text-green-700">set</span>' : '<span class="text-red-600">missing</span>' !!}</div>
                    @endforeach
                    <div class="pt-2"><div class="form-label">Webhook callback URL (Meta App → WhatsApp → Configuration)</div>
                        <input type="text" class="form-control" readonly value="{{ $webhookUrl }}" onclick="this.select()">
                        <p class="help">Subscribe to the <strong>messages</strong> field. Replies are matched to the newest open lead with that mobile number.</p></div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="document-text" /> Approved templates</h2></div>
                <div class="card-body small space-y-2">
                    <p class="muted">Create these in Meta Business Manager with the body variables in this order.</p>
                    @foreach ($templates as $key => $t)
                        <div><strong>{{ $t['label'] }}</strong> — <code>{{ $t['name'] }}</code> ({{ $t['language'] }})
                            @if ($t['header'] === 'document')<span class="badge badge-blue">PDF header</span>@endif
                            <div class="muted">@foreach ($t['params'] as $i => $p){!! '&#123;&#123;'.($i + 1).'&#125;&#125;' !!} {{ $p }}@if (! $loop->last), @endif @endforeach</div></div>
                    @endforeach
                    <p class="help">Automatic: RFQ acknowledgement on new website leads; PO reminder on the PO follow-up date; payment reminder every {{ config('whatsapp.payment_reminder_every_days') }} days while an invoice is overdue.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
