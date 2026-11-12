@extends('admin.layouts.app')

@section('title', 'Partner Applications')

@section('content')
    <x-admin.index-header icon="briefcase" title="Partner Applications" :count="$applications->total()"
        subtitle="Submitted through the Become a Partner form. Open an application to reply, add notes or change its status." />

    <div class="card">
        <x-admin.status-tabs :statuses="\App\Models\PartnerApplication::STATUSES" :counts="$statusCounts" :current="$status" />
        <x-admin.toolbar :search="$search" placeholder="Search company, name, email…">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
        </x-admin.toolbar>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Company</th><th>Contact</th><th>Region</th><th>Type</th><th>Status</th><th>Submitted</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td class="muted">{{ $applications->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('admin.partner-applications.show', $application) }}">{{ $application->company_name }}</a></td>
                            <td>
                                {{ $application->name }}
                                <div class="muted small">{{ $application->business_email }}</div>
                            </td>
                            <td><span class="badge badge-blue">{{ $application->region }}</span></td>
                            <td><span class="badge badge-gray">{{ $application->partner_type }}</span></td>
                            <td><x-admin.status-badge :status="$application->status" /></td>
                            <td class="nowrap muted">{{ $application->created_at->format('d M Y') }}</td>
                            <td class="nowrap" style="text-align:right">
                                <a href="{{ route('admin.partner-applications.show', $application) }}" class="btn btn-light btn-sm" title="View details"><x-heroicon-o-eye /></a>
                                <x-admin.delete-button :action="route('admin.partner-applications.destroy', $application)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><x-heroicon-o-briefcase />No partner applications yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $applications->links('admin.partials.pagination') }}
    </div>
@endsection
