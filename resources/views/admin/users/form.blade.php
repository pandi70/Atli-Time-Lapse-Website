@extends('admin.layouts.app')

@section('title', $user->exists ? 'Edit Admin User' : 'New Admin User')

@section('content')
    <div class="page-head">
        <h1><x-admin.icon name="users" class="head-icon" /> {{ $user->exists ? 'Edit '.$user->name : 'New Admin User' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>
            @if ($user->exists && ! $user->is(auth()->user()))
                <x-admin.delete-button :action="route('admin.users.destroy', $user)" label="Delete" message="Remove this admin? They will no longer be able to sign in." />
            @endif
        </div>
    </div>

    <form data-validate novalidate method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="max-w-3xl space-y-5 card card-body" autocomplete="off">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="form-label">Name</label>
                <input type="text" name="name" id="name" minlength="2" maxlength="40" pattern="{{ \App\Support\FormRules::HTML['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." required value="{{ old('name', $user->name) }}" class="form-control">
            </div>
            <div>
                <label for="email" class="form-label">Email (used to sign in)</label>
                <input type="email" name="email" id="email" maxlength="150" autocomplete="email" required value="{{ old('email', $user->email) }}" class="form-control">
            </div>
            <div>
                <label for="password" class="form-label">{{ $user->exists ? 'New password' : 'Password' }}</label>
                <input type="password" name="password" id="password" minlength="8" maxlength="72" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,72}" data-msg-pattern="Use 8+ characters with upper and lower case letters, a number and a symbol." {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="form-control">
                <p class="help mt-1">{{ $user->exists ? 'Leave blank to keep the current password. ' : '' }}At least 8 characters with upper and lower case letters, a number and a symbol.</p>
            </div>
            <div>
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" data-match="password" data-msg-match="The passwords do not match." {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="form-control">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 pt-2">
            <div>
                <label for="role" class="form-label">Role</label>
                <select name="role" id="role" class="form-control" required>
                    @foreach (\App\Support\Crm\Rbac::ROLES as $key => $label)
                        <option value="{{ $key }}" @selected(old('role', $user->getRoleNames()->first() ?? 'central_admin') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="help mt-1">Central Admin has full access; the other roles see only what SRS §2.2 allows (distributors: their own leads; Finance / Ops: won deals).</p>
            </div>
            <div>
                <label for="distributor_id" class="form-label">Distributor (for distributor users)</label>
                <select name="distributor_id" id="distributor_id" class="form-control">
                    <option value="">None</option>
                    @foreach ($distributors as $d)
                        <option value="{{ $d->id }}" @selected(old('distributor_id', $user->distributor_id) == $d->id)>{{ $d->company_name }}</option>
                    @endforeach
                </select>
            </div>
            <label class="form-check sm:col-span-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active !== false : true))>
                Active: can sign in. Untick to block access immediately (the user's records stay in place).</label>
        </div>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> {{ $user->exists ? 'Save changes' : 'Create admin' }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
