@extends('admin.layouts.app')

@section('title', $application->exists ? 'Edit Partner Application' : 'New Partner Application')

@section('content')
    <div class="page-head">
        <h1><x-heroicon-o-briefcase class="head-icon" /> {{ $application->exists ? 'Edit Partner Application' : 'New Partner Application' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.partner-applications.index') }}" class="btn btn-outline"><x-heroicon-o-arrow-left /> Back</a>

        @if ($application->exists)
            <x-admin.delete-button :action="route('admin.partner-applications.destroy', $application)" label="Delete" />
        @endif
        </div>
    </div>

    <form
        method="POST"
        action="{{ $application->exists ? route('admin.partner-applications.update', $application) : route('admin.partner-applications.store') }}"
        class="max-w-3xl space-y-5 card card-body"
    >
        @csrf
        @if ($application->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="form-label">Name</label>
                <input type="text" name="name" id="name" required value="{{ old('name', $application->name) }}"
                    class="form-control">
            </div>

            <div>
                <label for="business_email" class="form-label">Business email</label>
                <input type="email" name="business_email" id="business_email" required value="{{ old('business_email', $application->business_email) }}"
                    class="form-control">
            </div>

            <div>
                <label for="company_name" class="form-label">Company name</label>
                <input type="text" name="company_name" id="company_name" required value="{{ old('company_name', $application->company_name) }}"
                    class="form-control">
            </div>

            <div>
                <label for="website" class="form-label">Website</label>
                <input type="url" name="website" id="website" value="{{ old('website', $application->website) }}"
                    class="form-control">
            </div>

            <div>
                <label for="region" class="form-label">Region</label>
                <select name="region" id="region" required
                    class="form-control">
                    <option value="">Select a region</option>
                    @foreach ($regions as $name => $label)
                        <option value="{{ $name }}" {{ old('region', $application->region) === $name ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="partner_type" class="form-label">Partner type</label>
                <select name="partner_type" id="partner_type" required
                    class="form-control">
                    @foreach (['Distributor', 'Reseller', 'System Integrator', 'Other'] as $type)
                        <option value="{{ $type }}" {{ old('partner_type', $application->partner_type) === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="message" class="form-label">Inquiry</label>
            <textarea name="message" id="message" rows="4"
                class="form-control">{{ old('message', $application->message) }}</textarea>
        </div>

        <div class="max-w-xs">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" required
                class="form-control">
                @foreach (['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $value => $label)
                    <option value="{{ $value }}" {{ old('status', $application->status ?? 'new') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary">
                Save changes
            </button>
            <a href="{{ route('admin.partner-applications.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
