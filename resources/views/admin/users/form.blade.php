@extends('admin.layouts.app')

@section('title', $user->exists ? 'Edit Admin User' : 'New Admin User')

@section('content')
    <div class="page-head">
        <h1><x-heroicon-o-users class="head-icon" /> {{ $user->exists ? 'Edit '.$user->name : 'New Admin User' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline"><x-heroicon-o-arrow-left /> Back</a>
            @if ($user->exists && ! $user->is(auth()->user()))
                <x-admin.delete-button :action="route('admin.users.destroy', $user)" label="Delete" message="Remove this admin? They will no longer be able to sign in." />
            @endif
        </div>
    </div>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="max-w-3xl space-y-5 card card-body" autocomplete="off">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="form-label">Name</label>
                <input type="text" name="name" id="name" required value="{{ old('name', $user->name) }}" class="form-control">
            </div>
            <div>
                <label for="email" class="form-label">Email (used to sign in)</label>
                <input type="email" name="email" id="email" required value="{{ old('email', $user->email) }}" class="form-control">
            </div>
            <div>
                <label for="password" class="form-label">{{ $user->exists ? 'New password' : 'Password' }}</label>
                <input type="password" name="password" id="password" {{ $user->exists ? '' : 'required' }} minlength="8" autocomplete="new-password" class="form-control">
                <p class="help mt-1">{{ $user->exists ? 'Leave blank to keep the current password. ' : '' }}At least 8 characters.</p>
            </div>
            <div>
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="form-control">
            </div>
        </div>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary"><x-heroicon-o-check /> {{ $user->exists ? 'Save changes' : 'Create admin' }}</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
