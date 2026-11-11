@extends('admin.layouts.app')

@section('title', $quoteRequest->exists ? 'Edit Quote Request' : 'New Quote Request')

@section('content')
    <div class="page-head">
        <h1><x-heroicon-o-document-text class="head-icon" /> {{ $quoteRequest->exists ? 'Edit Quote Request' : 'New Quote Request' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.quote-requests.index') }}" class="btn btn-outline"><x-heroicon-o-arrow-left /> Back</a>

        @if ($quoteRequest->exists)
            <x-admin.delete-button :action="route('admin.quote-requests.destroy', $quoteRequest)" label="Delete" />
        @endif
        </div>
    </div>

    <form
        method="POST"
        action="{{ $quoteRequest->exists ? route('admin.quote-requests.update', $quoteRequest) : route('admin.quote-requests.store') }}"
        class="max-w-3xl space-y-5 card card-body"
    >
        @csrf
        @if ($quoteRequest->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="first_name" class="form-label">First name</label>
                <input type="text" name="first_name" id="first_name" required value="{{ old('first_name', $quoteRequest->first_name) }}"
                    class="form-control">
            </div>

            <div>
                <label for="last_name" class="form-label">Last name</label>
                <input type="text" name="last_name" id="last_name" required value="{{ old('last_name', $quoteRequest->last_name) }}"
                    class="form-control">
            </div>

            <div>
                <label for="business_email" class="form-label">Business email</label>
                <input type="email" name="business_email" id="business_email" required value="{{ old('business_email', $quoteRequest->business_email) }}"
                    class="form-control">
            </div>

            <div>
                <label for="company_name" class="form-label">Company / organization</label>
                <input type="text" name="company_name" id="company_name" required value="{{ old('company_name', $quoteRequest->company_name) }}"
                    class="form-control">
            </div>

            <div>
                <label for="product_id" class="form-label">Product of interest</label>
                <select name="product_id" id="product_id"
                    class="form-control">
                    <option value="">None</option>
                    @foreach ($products as $id => $name)
                        <option value="{{ $id }}" {{ (string) old('product_id', $quoteRequest->product_id) === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="quantity" class="form-label">Estimated quantity</label>
                <input type="number" name="quantity" id="quantity" min="1" value="{{ old('quantity', $quoteRequest->quantity) }}"
                    class="form-control">
            </div>

            <div>
                <label for="country" class="form-label">Country / region</label>
                <input type="text" name="country" id="country" required value="{{ old('country', $quoteRequest->country) }}"
                    class="form-control">
            </div>

            <div>
                <label for="city" class="form-label">City</label>
                <input type="text" name="city" id="city" required value="{{ old('city', $quoteRequest->city) }}"
                    class="form-control">
            </div>

            <div>
                <label for="postal_code" class="form-label">Zip / postal code</label>
                <input type="text" name="postal_code" id="postal_code" value="{{ old('postal_code', $quoteRequest->postal_code) }}"
                    class="form-control">
            </div>
        </div>

        <div>
            <label for="requirements" class="form-label">Project requirements & environment</label>
            <textarea name="requirements" id="requirements" rows="4" required
                class="form-control">{{ old('requirements', $quoteRequest->requirements) }}</textarea>
        </div>

        <div class="max-w-xs">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" required
                class="form-control">
                @foreach (['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $value => $label)
                    <option value="{{ $value }}" {{ old('status', $quoteRequest->status ?? 'new') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary">
                Save changes
            </button>
            <a href="{{ route('admin.quote-requests.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
