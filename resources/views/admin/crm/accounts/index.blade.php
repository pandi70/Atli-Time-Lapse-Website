@extends('admin.layouts.app')

@section('title', 'Customers')

@php use App\Models\Account; @endphp

@section('content')
    <x-admin.index-header icon="user-group" title="Customers" :count="$accounts->total()" subtitle="Customer Master: companies and their contacts. Website enquiries are matched and linked automatically.">
        @can('customers.manage')
            <a href="{{ route('admin.crm.accounts.create') }}" class="btn btn-primary"><x-admin.icon name="plus" /> New customer</a>
        @endcan
    </x-admin.index-header>

    <div class="card">
        <form method="GET" class="list-head" role="search">
            <div class="list-filters">
            <select name="status" class="form-control" aria-label="Customer status" onchange="this.form.requestSubmit()">
                <option value="">All statuses</option>
                @foreach (Account::STATUSES as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach
            </select>
            <label class="form-check"><input type="checkbox" name="duplicates" value="1" @checked(request('duplicates')) onchange="this.form.requestSubmit()"> Possible duplicates only</label>
            </div>
            <div class="list-search">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search company, GSTIN, city, contact, mobile, email…" aria-label="Search customers">
                <button type="submit" class="btn btn-light"><x-admin.icon name="magnifying-glass" /> Search</button>
                @if ($search || $status || request('duplicates'))<a href="{{ url()->current() }}" class="btn btn-light"><x-admin.icon name="x-mark" /> Clear</a>@endif
            </div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Customer</th><th>GSTIN</th><th>Location</th><th>Contacts</th><th>Leads</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td><a class="link" href="{{ route('admin.crm.accounts.show', $account) }}">{{ $account->name }}</a>
                                @if ($account->possible_duplicate)<span class="badge badge-yellow">Possible duplicate</span>@endif</td>
                            <td class="small">{{ $account->gstin ?: '—' }}</td>
                            <td class="small">{{ collect([$account->city, $account->state?->name])->filter()->implode(', ') ?: '—' }}</td>
                            <td>{{ $account->contacts_count }}</td>
                            <td>{{ $account->leads_count }}</td>
                            <td><span class="badge {{ $account->status === 'active_customer' ? 'badge-green' : ($account->status === 'verified' ? 'badge-blue' : 'badge-gray') }}">{{ Account::STATUSES[$account->status] ?? $account->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><x-admin.icon name="user-group" />No customers found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $accounts->links('admin.partials.pagination') }}
    </div>
@endsection
