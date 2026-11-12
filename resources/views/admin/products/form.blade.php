@extends('admin.layouts.app')

@section('title', $product->exists ? 'Edit Product' : 'New Product')

@section('content')
    @php
        $specs = $product->specs ?? [];
        $specKeys = old('specs_keys', array_keys($specs));
        $specValues = old('specs_values', array_values($specs));
        $fileInput = 'block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200';
    @endphp

    <div class="page-head">
        <div>
            <h1><x-heroicon-o-camera class="head-icon" /> {{ $product->exists ? 'Edit '.$product->name : 'New Product' }}</h1>
            <p class="page-sub">
                {{ $product->exists ? 'Changes appear on the website as soon as you save.' : 'Fill in the details below. Only the fields marked * are required.' }}
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline"><x-heroicon-o-arrow-left /> Back</a>
            @if ($product->exists)
                <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="btn btn-light"><x-heroicon-o-eye /> View on site</a>
                <x-admin.delete-button :action="route('admin.products.destroy', $product)" label="Delete" />
            @endif
        </div>
    </div>

    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data" class="product-form" id="productForm">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="product-layout">
            {{-- ═════ Main column ═════ --}}
            <div class="product-main">
                {{-- Basic information --}}
                <section class="card">
                    <div class="card-header"><h2><x-heroicon-o-information-circle /> Basic information</h2></div>
                    <div class="card-body grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="form-label">Product name <span class="req">*</span></label>
                            <input type="text" name="name" id="name" required value="{{ old('name', $product->name) }}" data-slug-source
                                class="form-control" placeholder="e.g. ATL4500G">
                        </div>
                        <div>
                            <label for="slug" class="form-label">URL slug <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-addon">/products/</span>
                                <input type="text" name="slug" id="slug" required value="{{ old('slug', $product->slug) }}" data-slug-target
                                    class="input-bare" placeholder="atl4500g">
                            </div>
                            <p class="help mt-1">Filled in automatically from the name.</p>
                        </div>
                        <div>
                            <label for="sku" class="form-label">SKU</label>
                            <input type="text" name="sku" id="sku" value="{{ old('sku', $product->sku) }}" class="form-control" placeholder="Optional stock code">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="short_description" class="form-label">Short description</label>
                            <input type="text" name="short_description" id="short_description" maxlength="1000"
                                value="{{ old('short_description', $product->short_description) }}" class="form-control"
                                placeholder="One line shown on product cards and at the top of the product page">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="description" class="form-label">Full description</label>
                            <textarea name="description" id="description" rows="6" class="form-control"
                                placeholder="Features, use cases and anything else customers should know.">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </section>

                {{-- Specifications --}}
                <section class="card" data-specs data-templates='@json($specTemplates)'>
                    <div class="card-header">
                        <h2><x-heroicon-o-list-bullet /> Specifications <span class="count-pill" data-spec-count>0</span></h2>
                        <button type="button" class="btn btn-light btn-sm" data-clear-specs hidden><x-heroicon-o-x-mark /> Clear all</button>
                    </div>
                    <div class="card-body space-y-3">
                        <div class="spec-templates">
                            <span class="spec-templates-label"><x-heroicon-o-sparkles /> Quick start: add common specs for</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($specTemplates as $key => $template)
                                    <button type="button" class="chip" data-spec-template="{{ $key }}">
                                        <x-dynamic-component :component="'heroicon-o-'.$template['icon']" /> {{ $template['label'] }}
                                        <span class="chip-count">{{ count($template['specs']) }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <p class="help">Adds the usual spec names with example values as hints. Specs you've already added aren't duplicated. Remove any you don't need with ✕.</p>
                        </div>

                        <div class="spec-head" data-spec-head>
                            <span></span><span>Spec name</span><span>Value</span><span></span>
                        </div>

                        <div data-specs-rows class="spec-rows">
                            @foreach ($specKeys as $index => $key)
                                <div class="spec-row" data-spec-row>
                                    <span class="spec-handle" title="Drag to reorder" data-drag-handle><x-heroicon-o-bars-2 /></span>
                                    <input type="text" name="specs_keys[]" value="{{ $key }}" list="specSuggestions" class="form-control" placeholder="e.g. Resolution">
                                    <input type="text" name="specs_values[]" value="{{ $specValues[$index] ?? '' }}" class="form-control" placeholder="Value">
                                    <button type="button" data-remove-row class="spec-remove" title="Remove this spec"><x-heroicon-o-x-mark /></button>
                                </div>
                            @endforeach
                        </div>

                        <div class="spec-empty" data-spec-empty>
                            <x-heroicon-o-list-bullet />
                            <span>No specifications yet. Pick a quick-start template above or add your own.</span>
                        </div>

                        <button type="button" data-add-spec-row class="add-row-btn"><x-heroicon-o-plus /> Add more spec</button>

                        <datalist id="specSuggestions">
                            @foreach ($specSuggestions as $suggestion)
                                <option value="{{ $suggestion }}">
                            @endforeach
                        </datalist>

                        <template data-spec-row-template>
                            <div class="spec-row" data-spec-row>
                                <span class="spec-handle" title="Drag to reorder" data-drag-handle><x-heroicon-o-bars-2 /></span>
                                <input type="text" name="specs_keys[]" list="specSuggestions" class="form-control" placeholder="e.g. Resolution">
                                <input type="text" name="specs_values[]" class="form-control" placeholder="Value">
                                <button type="button" data-remove-row class="spec-remove" title="Remove this spec"><x-heroicon-o-x-mark /></button>
                            </div>
                        </template>
                        <p class="help">Rows without a spec name are ignored when saving. Press Enter in a value to add the next row.</p>
                    </div>
                </section>

                {{-- Downloads --}}
                <section class="card">
                    <div class="card-header">
                        <h2><x-heroicon-o-arrow-down-tray /> Downloads</h2>
                        <span class="muted small">Manuals, datasheets, brochures…</span>
                    </div>
                    <div class="card-body space-y-3">
                        <div data-documents-rows data-next-index="{{ $product->documents->count() }}" class="space-y-2">
                            @foreach ($product->documents as $index => $document)
                                <div class="doc-row" data-document-row>
                                    <input type="hidden" name="documents[{{ $index }}][id]" value="{{ $document->id }}">
                                    <x-heroicon-o-document-text class="doc-icon" />
                                    <input type="text" name="documents[{{ $index }}][label]" value="{{ $document->label }}" placeholder="e.g. User Manual (PDF)" class="form-control">
                                    <a href="{{ asset('storage/'.$document->file_path) }}" target="_blank" class="link small nowrap">Current file</a>
                                    <input type="file" name="documents[{{ $index }}][file]" class="{{ $fileInput }}">
                                    <input type="hidden" name="documents[{{ $index }}][remove]" value="0" data-remove-flag>
                                    <button type="button" data-remove-document class="spec-remove" title="Remove document"><x-heroicon-o-x-mark /></button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" data-add-document-row class="add-row-btn"><x-heroicon-o-plus /> Add document</button>

                        <template data-document-row-template>
                            <div class="doc-row" data-document-row>
                                <input type="hidden" name="documents[__INDEX__][id]" value="">
                                <x-heroicon-o-document-text class="doc-icon" />
                                <input type="text" name="documents[__INDEX__][label]" placeholder="e.g. User Manual (PDF)" class="form-control">
                                <input type="file" name="documents[__INDEX__][file]" class="{{ $fileInput }}">
                                <input type="hidden" name="documents[__INDEX__][remove]" value="0" data-remove-flag>
                                <button type="button" data-remove-document class="spec-remove" title="Remove document"><x-heroicon-o-x-mark /></button>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            {{-- ═════ Sidebar ═════ --}}
            <aside class="product-side">
                <section class="card">
                    <div class="card-header"><h2><x-heroicon-o-globe-alt /> Publishing</h2></div>
                    <div class="card-body space-y-4">
                        <label class="switch-row">
                            <span><strong>Active</strong><small>Visible on the website</small></span>
                            <input type="checkbox" name="is_active" value="1" class="switch" {{ old('is_active', $product->exists ? $product->is_active : true) ? 'checked' : '' }}>
                        </label>
                        <label class="switch-row">
                            <span><strong>Featured</strong><small>Shown on the homepage</small></span>
                            <input type="checkbox" name="is_featured" value="1" class="switch" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                        </label>
                        <div>
                            <label for="category_id" class="form-label">Category <span class="req">*</span></label>
                            <select name="category_id" id="category_id" required class="form-control">
                                <option value="">Select a category</option>
                                @foreach ($categories as $id => $name)
                                    <option value="{{ $id }}" {{ (string) old('category_id', $product->category_id) === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="sort_order" class="form-label">Sort order <span class="req">*</span></label>
                            <input type="number" name="sort_order" id="sort_order" required value="{{ old('sort_order', $product->sort_order ?? 0) }}" class="form-control">
                            <p class="help mt-1">Lower numbers appear first.</p>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2><x-heroicon-o-currency-dollar /> Pricing</h2></div>
                    <div class="card-body space-y-4">
                        <div>
                            <label for="price" class="form-label">Price <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-addon">$</span>
                                <input type="number" step="0.01" min="0" name="price" id="price" required value="{{ old('price', $product->price) }}" class="input-bare" placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label for="sale_price" class="form-label">Sale price</label>
                            <div class="input-group">
                                <span class="input-addon">$</span>
                                <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" value="{{ old('sale_price', $product->sale_price) }}" class="input-bare" placeholder="Leave empty if not on sale">
                            </div>
                        </div>
                        <div>
                            <label for="price_prefix" class="form-label">Price prefix</label>
                            <input type="text" name="price_prefix" id="price_prefix" placeholder='e.g. "From"' value="{{ old('price_prefix', $product->price_prefix) }}" class="form-control">
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2><x-heroicon-o-photo /> Images</h2></div>
                    <div class="card-body space-y-5">
                        <div>
                            <label class="form-label">Cover image</label>
                            <div class="cover-preview" data-cover-preview>
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="">
                                @else
                                    <span class="cover-empty"><x-heroicon-o-photo /> No image yet</span>
                                @endif
                            </div>
                            <input type="file" name="image" accept="image/*" class="mt-2 {{ $fileInput }}" data-cover-input>
                            @if ($product->image)
                                <label class="form-check mt-2"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                            @endif
                            <p class="help mt-1">JPG, PNG or WebP, up to 5 MB. A white or plain background looks best.</p>
                        </div>

                        <div>
                            <label class="form-label">Gallery images</label>
                            <p class="help">Extra photos shown in the product slideshow after the cover image.</p>
                            @if (! empty($product->gallery))
                                <div class="gallery-grid mt-2">
                                    @foreach ($product->gallery as $path)
                                        <label class="gallery-item" title="Tick to remove">
                                            <img src="{{ asset('storage/'.$path) }}" alt="">
                                            <span><input type="checkbox" name="remove_gallery[]" value="{{ $path }}"> Remove</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                            <input type="file" name="gallery[]" accept="image/*" multiple class="mt-2 {{ $fileInput }}" data-gallery-input>
                            <div class="gallery-grid mt-2" data-gallery-preview></div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        <div class="save-bar">
            <span class="muted small">{{ $product->exists ? 'Last updated '.$product->updated_at?->diffForHumans() : 'New product, not saved yet' }}</span>
            <div class="flex gap-2">
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary"><x-heroicon-o-check /> {{ $product->exists ? 'Save changes' : 'Create product' }}</button>
            </div>
        </div>
    </form>
@endsection
