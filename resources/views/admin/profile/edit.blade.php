@extends('admin.layouts.app')

@section('title', 'My Profile')

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="user-circle" class="head-icon" /> My Profile</h1>
            <p class="page-sub">Your sign-in details for this admin panel.</p>
        </div>
    </div>

    <div class="profile-hero card card-body">
        <span class="inbox-avatar lg" style="--c:#1a3a5c">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div>
            <strong>{{ $user->name }}</strong>
            <span class="muted">{{ $user->email }}</span>
            <span class="muted small">Admin since {{ $user->created_at?->format('F Y') }}</span>
        </div>
    </div>

    <div class="grid-2 max-w-5xl">
        <form data-validate novalidate method="POST" action="{{ route('admin.profile.update') }}" class="card">
            @csrf
            @method('PUT')
            <div class="card-header"><h2><x-admin.icon name="identification" /> Account details</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label for="name" class="form-label">Name</label>
                    <input type="text" name="name" id="name" minlength="2" maxlength="40" pattern="{{ \App\Support\FormRules::HTML['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="name" required value="{{ old('name', $user->name) }}" class="form-control">
                </div>
                <div>
                    <label for="email" class="form-label">Email (used to sign in)</label>
                    <input type="email" name="email" id="email" maxlength="150" autocomplete="email" required value="{{ old('email', $user->email) }}" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Save details</button>
            </div>
        </form>

        <form data-validate novalidate method="POST" action="{{ route('admin.profile.password') }}" class="card" autocomplete="off">
            @csrf
            @method('PUT')
            <div class="card-header"><h2><x-admin.icon name="key" /> Change password</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label for="current_password" class="form-label">Current password</label>
                    <input type="password" name="current_password" id="current_password" maxlength="255" required autocomplete="current-password" class="form-control">
                </div>
                <div>
                    <label for="password" class="form-label">New password</label>
                    <input type="password" name="password" id="password" minlength="8" maxlength="72" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,72}" data-msg-pattern="Use 8+ characters with upper and lower case letters, a number and a symbol." required autocomplete="new-password" class="form-control">
                    <p class="help mt-1">At least 8 characters with upper and lower case letters, a number and a symbol.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Confirm new password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" data-match="password" data-msg-match="The passwords do not match." required autocomplete="new-password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary"><x-admin.icon name="lock-closed" /> Update password</button>
            </div>
        </form>
    </div>
@endsection
