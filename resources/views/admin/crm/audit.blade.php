@extends('admin.layouts.app')

@section('title', 'Audit Log')

@php use App\Support\Crm\India; @endphp

@section('content')
    <x-admin.index-header icon="shield" title="Audit log" :count="$logs->total()" subtitle="Immutable record of stage changes, quote edits and approvals, customer master edits, reassignments and security events." />
    <div class="card">
        <form method="GET" class="list-head" role="search">
            <div class="list-filters">
            <select name="entity" class="form-control" aria-label="Record type" onchange="this.form.requestSubmit()"><option value="">All records</option>
                @foreach ($entities as $e)<option value="{{ $e }}" @selected($filters['entity'] === $e)>{{ $e }}</option>@endforeach</select>
            <select name="user_id" class="form-control" aria-label="User" onchange="this.form.requestSubmit()"><option value="">All users</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected($filters['userId'] == $u->id)>{{ $u->name }}</option>@endforeach</select>
            </div>
            <div class="list-search">
                <input type="search" name="action" class="form-control" placeholder="Search action, e.g. stage, security…" value="{{ $filters['action'] }}" aria-label="Search actions">
                <button type="submit" class="btn btn-light"><x-admin.icon name="magnifying-glass" /> Search</button>
                @if ($filters['entity'] || $filters['action'] || $filters['userId'])<a href="{{ url()->current() }}" class="btn btn-light"><x-admin.icon name="x-mark" /> Clear</a>@endif
            </div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>When (IST)</th><th>User</th><th>Action</th><th>Record</th><th>Changes</th><th>IP</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="{{ str_starts_with($log->action, 'security') ? 'row-breached' : '' }}">
                            <td class="nowrap small">{{ India::ist($log->created_at, 'd M Y, h:i:s A') }}</td>
                            <td class="small">{{ $log->user?->name ?? 'System' }}</td>
                            <td><code class="small">{{ $log->action }}</code></td>
                            <td class="small">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                            <td class="small" style="max-width:480px">
                                @foreach ($log->new_values ?? [] as $field => $new)
                                    <div><strong>{{ $field }}</strong>:
                                        @if (array_key_exists($field, $log->old_values ?? []))<span class="diff-removed">{{ \Illuminate\Support\Str::limit(is_scalar($log->old_values[$field]) ? (string) $log->old_values[$field] : json_encode($log->old_values[$field]), 80) }}</span> →@endif
                                        <span class="diff-added">{{ \Illuminate\Support\Str::limit(is_scalar($new) ? (string) $new : json_encode($new), 80) }}</span></div>
                                @endforeach
                                @if ($log->remarks)<div class="muted">{{ $log->remarks }}</div>@endif
                            </td>
                            <td class="small muted">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty">No entries.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links('admin.partials.pagination') }}
    </div>
@endsection
