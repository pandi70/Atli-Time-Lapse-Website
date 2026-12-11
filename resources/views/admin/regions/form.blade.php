@extends('admin.layouts.app')

@section('title', $region->exists ? 'Edit Region' : 'New Region')

@section('content')
    <div class="page-head">
        <h1><x-admin.icon name="globe-alt" class="head-icon" /> {{ $region->exists ? 'Edit Region' : 'New Region' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.regions.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>

        @if ($region->exists)
            <x-admin.delete-button :action="route('admin.regions.destroy', $region)" label="Delete" />
        @endif
        </div>
    </div>

    <form data-validate novalidate
        method="POST"
        action="{{ $region->exists ? route('admin.regions.update', $region) : route('admin.regions.store') }}"
        class="max-w-xl space-y-5 card card-body"
    >
        @csrf
        @if ($region->exists) @method('PUT') @endif

        <div>
            <label for="name" class="form-label">Name</label>
            <input
                type="text" name="name" id="name" minlength="2" maxlength="100" pattern="{{ \App\Support\FormRules::HTML['place'] }}" data-msg-pattern="Use letters, spaces, dots and hyphens only." required
                value="{{ old('name', $region->name) }}"
                class="form-control"
            >
        </div>

        <div class="max-w-xs">
            <label for="sort_order" class="form-label">Sort order</label>
            <input
                type="number" name="sort_order" id="sort_order" min="0" max="9999" step="1" required
                value="{{ old('sort_order', $region->sort_order ?? 0) }}"
                class="form-control"
            >
        </div>

        <label class="form-check">
            <input type="checkbox" name="is_active" value="1"  {{ old('is_active', $region->exists ? $region->is_active : true) ? 'checked' : '' }}>
            Active
        </label>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary">
                Save
            </button>
            <a href="{{ route('admin.regions.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
