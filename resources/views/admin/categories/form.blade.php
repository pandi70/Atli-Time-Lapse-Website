@extends('admin.layouts.app')

@section('title', $category->exists ? 'Edit Category' : 'New Category')

@section('content')
    <div class="page-head">
        <h1><x-heroicon-o-squares-2x2 class="head-icon" /> {{ $category->exists ? 'Edit Category' : 'New Category' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline"><x-heroicon-o-arrow-left /> Back</a>

        @if ($category->exists)
            <x-admin.delete-button :action="route('admin.categories.destroy', $category)" label="Delete" />
        @endif
        </div>
    </div>

    <form
        method="POST"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        class="max-w-2xl space-y-5 card card-body"
    >
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="form-label">Name</label>
                <input
                    type="text" name="name" id="name" required
                    value="{{ old('name', $category->name) }}"
                    data-slug-source
                    class="form-control"
                >
            </div>

            <div>
                <label for="slug" class="form-label">Slug</label>
                <input
                    type="text" name="slug" id="slug" required
                    value="{{ old('slug', $category->slug) }}"
                    data-slug-target
                    class="form-control"
                >
            </div>
        </div>

        <div>
            <label for="description" class="form-label">Description</label>
            <textarea
                name="description" id="description" rows="4"
                class="form-control"
            >{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="max-w-xs">
            <label for="sort_order" class="form-label">Sort order</label>
            <input
                type="number" name="sort_order" id="sort_order" required
                value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                class="form-control"
            >
        </div>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary">
                Save
            </button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
