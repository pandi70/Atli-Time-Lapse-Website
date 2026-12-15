@extends('admin.layouts.app')

@section('title', 'Unmatched Email')

@php use App\Support\Crm\India; @endphp

@section('content')
    <x-admin.index-header icon="envelope-open" title="Unmatched email" :count="$emails->total()"
        subtitle="Inbound emails that could not be matched to a lead by thread headers, reply token or subject. Nothing is dropped: link each one in two clicks or start a new lead." />

    <div class="card">
        @forelse ($emails as $email)
            <div class="tl-item" style="grid-template-columns: minmax(0,1fr) 320px">
                <div>
                    <div class="tl-title"><a class="link" href="{{ route('admin.crm.emails.show', $email) }}">{{ $email->subject ?: '(no subject)' }}</a>
                        @if ($email->kind === 'bounce')<span class="badge badge-red">Bounce</span>@endif</div>
                    <div class="tl-meta">{{ $email->from_name }} &lt;{{ $email->from_email }}&gt; · {{ India::ist($email->created_at) }}</div>
                    <div class="tl-body">{{ $email->preview(260) }}</div>
                </div>
                <div class="space-y-2">
                    <form method="POST" action="{{ route('admin.crm.emails.link', $email) }}" class="flex gap-1">
                        @csrf
                        <input type="text" name="reference" class="form-control" placeholder="RFQ-2627-0001" required list="sugg{{ $email->id }}">
                        <datalist id="sugg{{ $email->id }}">
                            @foreach ($suggestions[$email->id] ?? [] as $lead)<option value="{{ $lead->reference }}">{{ $lead->company_name ?: $lead->contact_name }}</option>@endforeach
                        </datalist>
                        <button class="btn btn-primary btn-sm"><x-admin.icon name="link" /> Link</button>
                    </form>
                    @foreach ($suggestions[$email->id] ?? [] as $lead)
                        <form method="POST" action="{{ route('admin.crm.emails.link', $email) }}">@csrf
                            <input type="hidden" name="reference" value="{{ $lead->reference }}">
                            <button class="btn btn-light btn-sm w-full" style="justify-content:flex-start">Link to {{ $lead->reference }} · {{ $lead->company_name ?: $lead->contact_name }}</button>
                        </form>
                    @endforeach
                    <div class="flex gap-1">
                        @can('leads.create')
                            <form method="POST" action="{{ route('admin.crm.emails.spawn', $email) }}" class="grow">@csrf<button class="btn btn-light btn-sm w-full"><x-admin.icon name="plus" /> New lead</button></form>
                        @endcan
                        <form method="POST" action="{{ route('admin.crm.emails.dismiss', $email) }}" data-confirm="Remove this email from the queue? It stays in the database.">@csrf<button class="btn btn-light btn-sm">Dismiss</button></form>
                    </div>
                </div>
            </div>
        @empty
            <div class="empty"><x-admin.icon name="check-circle" />No unmatched email. Every reply has found its lead.</div>
        @endforelse
        {{ $emails->links('admin.partials.pagination') }}
    </div>
@endsection
