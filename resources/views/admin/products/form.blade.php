@extends('admin.layouts.app')

@section('title', $product->exists ? 'Edit Product' : 'New Product')

@section('content')
    <div class="page-head">
        <h1><x-heroicon-o-camera class="head-icon" /> {{ $product->exists ? 'Edit Product' : 'New Product' }}</h1>

        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline"><x-heroicon-o-arrow-left /> Back</a>

        @if ($product->exists)
            <x-admin.delete-button :action="route('admin.products.destroy', $product)" label="Delete" />
        @endif
        </div>
    </div>

    <form
        method="POST"
        action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data"
        class="max-w-4xl space-y-8 card card-body"
    >
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="category_id" class="form-label">Category</label>
                <select name="category_id" id="category_id" required
                    class="form-control">
                    <option value="">Select a category</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" {{ (string) old('category_id', $product->category_id) === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div></div>

            <div>
                <label for="name" class="form-label">Name</label>
                <input type="text" name="name" id="name" required value="{{ old('name', $product->name) }}" data-slug-source
                    class="form-control">
            </div>

            <div>
                <label for="slug" class="form-label">Slug</label>
                <input type="text" name="slug" id="slug" required value="{{ old('slug', $product->slug) }}" data-slug-target
                    class="form-control">
            </div>

            <div>
                <label for="sku" class="form-label">SKU</label>
                <input type="text" name="sku" id="sku" value="{{ old('sku', $product->sku) }}"
                    class="form-control">
            </div>

            <div>
                <label for="price_prefix" class="form-label">Price prefix</label>
                <input type="text" name="price_prefix" id="price_prefix" placeholder='e.g. "From"' value="{{ old('price_prefix', $product->price_prefix) }}"
                    class="form-control">
            </div>

            <div>
                <label for="price" class="form-label">Price</label>
                <div class="input-group mt-1">
                    <span class="pl-3 text-sm text-slate-400">$</span>
                    <input type="number" step="0.01" min="0" name="price" id="price" required value="{{ old('price', $product->price) }}"
                        class="w-full rounded-lg border-0 px-2 py-2 text-sm focus:outline-none focus:ring-0">
                </div>
            </div>

            <div>
                <label for="sale_price" class="form-label">Sale price</label>
                <div class="input-group mt-1">
                    <span class="pl-3 text-sm text-slate-400">$</span>
                    <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" value="{{ old('sale_price', $product->sale_price) }}"
                        class="w-full rounded-lg border-0 px-2 py-2 text-sm focus:outline-none focus:ring-0">
                </div>
            </div>
        </div>

        <div>
            <label for="short_description" class="form-label">Short description</label>
            <input type="text" name="short_description" id="short_description" value="{{ old('short_description', $product->short_description) }}"
                class="form-control">
        </div>

        <div>
            <label for="description" class="form-label">Description</label>
            <textarea name="description" id="description" rows="5"
                class="form-control">{{ old('description', $product->description) }}</textarea>
        </div>

        {{-- Specifications --}}
        <div>
            <div class="flex items-center justify-between">
                <label class="form-label">Specifications</label>
                <button type="button" data-add-spec-row class="link">+ Add spec</button>
            </div>

            <div data-specs-rows class="mt-2 space-y-2">
                @foreach (old('specs_keys', array_keys($product->specs ?? [])) as $index => $key)
                    <div class="flex items-center gap-2" data-spec-row>
                        <input type="text" name="specs_keys[]" placeholder="Spec" value="{{ $key }}"
                            class="form-control w-1/3">
                        <input type="text" name="specs_values[]" placeholder="Value" value="{{ old('specs_values.'.$index, ($product->specs ?? [])[$key] ?? '') }}"
                            class="form-control flex-1">
                        <button type="button" data-remove-row class="text-slate-400 hover:text-red-600">
                            <x-heroicon-o-trash class="size-5" />
                        </button>
                    </div>
                @endforeach
            </div>

            <template data-spec-row-template>
                <div class="flex items-center gap-2" data-spec-row>
                    <input type="text" name="specs_keys[]" placeholder="Spec"
                        class="form-control w-1/3">
                    <input type="text" name="specs_values[]" placeholder="Value"
                        class="form-control flex-1">
                    <button type="button" data-remove-row class="text-slate-400 hover:text-red-600">
                        <x-heroicon-o-trash class="size-5" />
                    </button>
                </div>
            </template>
        </div>

        {{-- Cover image --}}
        <div>
            <label class="form-label">Cover image</label>

            @if ($product->image)
                <div class="mt-2 flex items-center gap-3">
                    <img src="{{ asset('storage/'.$product->image) }}" class="h-24 w-24 rounded-lg object-cover ring-1 ring-slate-200">
                    <label class="form-check">
                        <input type="checkbox" name="remove_image" value="1" >
                        Remove current image
                    </label>
                </div>
            @endif

            <input type="file" name="image" accept="image/*"
                class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
        </div>

        {{-- Gallery images --}}
        <div>
            <label class="form-label">Gallery images</label>
            <p class="help">Extra photos shown in the product slideshow, after the cover image.</p>

            @if (! empty($product->gallery))
                <div class="mt-2 flex flex-wrap gap-4">
                    @foreach ($product->gallery as $path)
                        <label class="flex flex-col items-center gap-1 text-xs text-slate-600">
                            <img src="{{ asset('storage/'.$path) }}" class="h-20 w-20 rounded-lg object-cover ring-1 ring-slate-200">
                            <span class="flex items-center gap-1">
                                <input type="checkbox" name="remove_gallery[]" value="{{ $path }}" >
                                Remove
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            <input type="file" name="gallery[]" accept="image/*" multiple
                class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <label class="form-check">
                <input type="checkbox" name="is_featured" value="1"  {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                Featured
            </label>

            <label class="form-check">
                <input type="checkbox" name="is_active" value="1"  {{ old('is_active', $product->exists ? $product->is_active : true) ? 'checked' : '' }}>
                Active
            </label>

            <div>
                <label for="sort_order" class="form-label">Sort order</label>
                <input type="number" name="sort_order" id="sort_order" required value="{{ old('sort_order', $product->sort_order ?? 0) }}"
                    class="form-control">
            </div>
        </div>

        {{-- Downloads / documents --}}
        <div>
            <div class="flex items-center justify-between">
                <label class="form-label">Downloads</label>
                <button type="button" data-add-document-row class="link">+ Add document</button>
            </div>

            <div data-documents-rows data-next-index="{{ $product->documents->count() }}" class="mt-2 space-y-3">
                @foreach ($product->documents as $index => $document)
                    <div class="flex items-center gap-2 rounded-lg border border-slate-200 p-3" data-document-row>
                        <input type="hidden" name="documents[{{ $index }}][id]" value="{{ $document->id }}">
                        <input type="text" name="documents[{{ $index }}][label]" value="{{ $document->label }}" placeholder="e.g. User Manual (PDF)"
                            class="form-control w-1/3">
                        <a href="{{ asset('storage/'.$document->file_path) }}" target="_blank" class="link">Current file</a>
                        <input type="file" name="documents[{{ $index }}][file]"
                            class="flex-1 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                        <input type="hidden" name="documents[{{ $index }}][remove]" value="0" data-remove-flag>
                        <button type="button" data-remove-document class="text-slate-400 hover:text-red-600">
                            <x-heroicon-o-trash class="size-5" />
                        </button>
                    </div>
                @endforeach
            </div>

            <template data-document-row-template>
                <div class="flex items-center gap-2 rounded-lg border border-slate-200 p-3" data-document-row>
                    <input type="hidden" name="documents[__INDEX__][id]" value="">
                    <input type="text" name="documents[__INDEX__][label]" placeholder="e.g. User Manual (PDF)"
                        class="form-control w-1/3">
                    <input type="file" name="documents[__INDEX__][file]"
                        class="flex-1 text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                    <input type="hidden" name="documents[__INDEX__][remove]" value="0" data-remove-flag>
                    <button type="button" data-remove-document class="text-slate-400 hover:text-red-600">
                        <x-heroicon-o-trash class="size-5" />
                    </button>
                </div>
            </template>
        </div>

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn btn-primary">
                Save
            </button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
@endsection
