@extends('admin.layouts.app')

@section('title', 'Email')

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="{{ $email->direction === 'in' ? 'envelope-open' : 'paper-airplane' }}" class="head-icon" /> {{ $email->subject ?: '(no subject)' }}</h1>
            <p class="page-sub">
                {{ $email->direction === 'in' ? 'Received' : 'Sent' }} {{ India::ist($email->sent_at ?? $email->created_at) }} IST
                · <span class="badge {{ $email->statusColor() }}">{{ ucfirst(str_replace('_', ' ', $email->status)) }}</span>
                @if ($email->matched_by) · matched by {{ $email->matched_by }}@endif
            </p>
        </div>
        <div class="page-actions">
            @if ($email->lead)
                <a href="{{ route('admin.crm.leads.show', $email->lead) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> {{ $email->lead->reference }}</a>
            @else
                <a href="{{ route('admin.crm.emails.unmatched') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Unmatched</a>
            @endif
        </div>
    </div>

    <div class="card">
        <dl class="detail-list">
            <div><dt>From</dt><dd>{{ $email->from_name ? $email->from_name.' ' : '' }}&lt;{{ $email->from_email }}&gt;</dd></div>
            <div><dt>To</dt><dd>{{ implode(', ', $email->to ?? []) }}</dd></div>
            @if ($email->cc)<div><dt>CC</dt><dd>{{ implode(', ', $email->cc) }}</dd></div>@endif
            @if ($email->bcc)<div><dt>BCC</dt><dd>{{ implode(', ', $email->bcc) }}</dd></div>@endif
            @if ($email->error)<div><dt>Error</dt><dd class="text-red-600">{{ $email->error }}</dd></div>@endif
            @if ($email->quote)<div><dt>Quote</dt><dd><a class="link" href="{{ route('admin.crm.quotes.show', $email->quote) }}">{{ $email->quote->label() }}</a></dd></div>@endif
        </dl>
        @if ($email->attachments)
            <div class="card-body flex flex-wrap gap-2" style="border-top:1px solid var(--border)">
                @foreach ($email->attachments as $i => $file)
                    <a class="btn btn-light btn-sm" href="{{ route('admin.crm.emails.attachment', [$email, $i]) }}"><x-admin.icon name="document-text" /> {{ $file['name'] }}</a>
                @endforeach
            </div>
        @endif
        <div class="card-body" style="border-top:1px solid var(--border)">
            @if ($email->direction === 'out' && $email->body_html)
                <div class="message-body">{!! $email->body_html !!}</div>
            @else
                {{-- Inbound HTML is never rendered: show the plain text to avoid scripts and tracking pixels. --}}
                <div class="message-body" style="white-space:pre-wrap">{{ $email->body_text ?: strip_tags((string) $email->body_html) }}</div>
            @endif
        </div>
    </div>
@endsection
