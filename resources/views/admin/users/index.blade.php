@extends('admin.layouts.app')

@section('title', 'Admin Users')

@section('content')
    <x-admin.index-header icon="users" title="Admin Users" :count="$users->total()"
        subtitle="People who can sign in to this admin panel."
        :create-route="route('admin.users.create')" create-label="New Admin" />

    <div class="card">
        <div class="list-head">
            <x-admin.toolbar :search="$search" placeholder="Search name or email…" />
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>User</th><th>Email</th><th>Role</th><th>Added</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="inbox-avatar sm" style="--c:#1a3a5c">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <a class="link" href="{{ route('admin.users.edit', $user) }}">{{ $user->name }}</a>
                                    @if ($user->is(auth()->user()))
                                        <span class="badge badge-purple">You</span>
                                    @endif
                                </div>
                            </td>
                            <td class="muted">{{ $user->email }}</td>
                            <td><span class="badge badge-blue">{{ $user->roleLabel() }}</span>@if ($user->is_active === false) <span class="badge badge-gray">Inactive</span>@endif @if ($user->hasTwoFactor()) <span class="badge badge-green" title="Two-factor sign-in on">2FA</span>@endif</td>
                            <td class="muted nowrap">{{ $user->created_at?->format('d M Y') }}</td>
                            <td class="nowrap" style="text-align:right">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-edit btn-sm" title="Edit"><x-admin.icon name="pencil" /></a>
                                @unless ($user->is(auth()->user()))
                                    <x-admin.delete-button :action="route('admin.users.destroy', $user)" message="Remove this admin? They will no longer be able to sign in." />
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><x-admin.icon name="users" />No users match your search.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links('admin.partials.pagination') }}
    </div>
@endsection
