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
            <h1><x-admin.icon name="camera" class="head-icon" /> {{ $product->exists ? 'Edit '.$product->name : 'New Product' }}</h1>
            <p class="page-sub">
                {{ $product->exists ? 'Changes appear on the website as soon as you save.' : 'Fill in the details below. Only the fields marked * are required.' }}
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>
            @if ($product->exists)
                <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="btn btn-light"><x-admin.icon name="eye" /> View on site</a>
                <x-admin.delete-button :action="route('admin.products.destroy', $product)" label="Delete" />
            @endif
        </div>
    </div>

    <form data-validate novalidate method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data" class="product-form" id="productForm">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="product-layout">
            {{-- ═════ Main column ═════ --}}
            <div class="product-main">
                {{-- Basic information --}}
                <section class="card">
                    <div class="card-header"><h2><x-admin.icon name="information-circle" /> Basic information</h2></div>
                    <div class="card-body grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="form-label">Product name <span class="req">*</span></label>
                            <input type="text" name="name" id="name" minlength="2" maxlength="150" required value="{{ old('name', $product->name) }}" data-slug-source
                                class="form-control" placeholder="e.g. ATL4500G">
                        </div>
                        <div>
                            <label for="slug" class="form-label">URL slug <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-addon">/products/</span>
                                <input type="text" name="slug" id="slug" minlength="2" maxlength="150" pattern="{{ \App\Support\FormRules::HTML['slug'] }}" data-msg-pattern="Lowercase letters, digits and single hyphens only, e.g. atl4500g." required value="{{ old('slug', $product->slug) }}" data-slug-target
                                    class="input-bare" placeholder="atl4500g">
                            </div>
                            <p class="help mt-1">Filled in automatically from the name.</p>
                        </div>
                        <div>
                            <label for="sku" class="form-label">SKU</label>
                            <input type="text" name="sku" id="sku" maxlength="50" pattern="{{ \App\Support\FormRules::HTML['sku'] }}" data-msg-pattern="Letters, digits and - _ . / only." value="{{ old('sku', $product->sku) }}" class="form-control" placeholder="Optional stock code">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="short_description" class="form-label">Short description</label>
                            <input type="text" name="short_description" id="short_description" data-counter maxlength="1000"
                                value="{{ old('short_description', $product->short_description) }}" class="form-control"
                                placeholder="One line shown on product cards and at the top of the product page">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="description" class="form-label">Full description</label>
                            <textarea name="description" id="description" maxlength="20000" rows="6" class="form-control"
                                placeholder="Features, use cases and anything else customers should know.">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </section>

                {{-- Specifications --}}
                <section class="card" data-specs data-templates='@json($specTemplates)'>
                    <div class="card-header">
                        <h2><x-admin.icon name="list-bullet" /> Specifications <span class="count-pill" data-spec-count>0</span></h2>
                        <button type="button" class="btn btn-light btn-sm" data-clear-specs hidden><x-admin.icon name="x-mark" /> Clear all</button>
                    </div>
                    <div class="card-body space-y-3">
                        <div class="spec-templates">
                            <span class="spec-templates-label"><x-admin.icon name="sparkles" /> Quick start: add common specs for</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($specTemplates as $key => $template)
                                    <button type="button" class="chip" data-spec-template="{{ $key }}">
                                        <x-admin.icon :name="$template['icon']" /> {{ $template['label'] }}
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
                                    <span class="spec-handle" title="Drag to reorder" data-drag-handle><x-admin.icon name="bars-2" /></span>
                                    <input type="text" name="specs_keys[]" maxlength="100" aria-label="Specification name" value="{{ $key }}" list="specSuggestions" class="form-control" placeholder="e.g. Resolution">
                                    <input type="text" name="specs_values[]" maxlength="255" aria-label="Specification value" value="{{ $specValues[$index] ?? '' }}" class="form-control" placeholder="Value">
                                    <button type="button" data-remove-row class="spec-remove" title="Remove this spec"><x-admin.icon name="x-mark" /></button>
                                </div>
                            @endforeach
                        </div>

                        <div class="spec-empty" data-spec-empty>
                            <x-admin.icon name="list-bullet" />
                            <span>No specifications yet. Pick a quick-start template above or add your own.</span>
                        </div>

                        <button type="button" data-add-spec-row class="add-row-btn"><x-admin.icon name="plus" /> Add more spec</button>

                        <datalist id="specSuggestions">
                            @foreach ($specSuggestions as $suggestion)
                                <option value="{{ $suggestion }}">
                            @endforeach
                        </datalist>

                        <template data-spec-row-template>
                            <div class="spec-row" data-spec-row>
                                <span class="spec-handle" title="Drag to reorder" data-drag-handle><x-admin.icon name="bars-2" /></span>
                                <input type="text" name="specs_keys[]" maxlength="100" aria-label="Specification name" list="specSuggestions" class="form-control" placeholder="e.g. Resolution">
                                <input type="text" name="specs_values[]" maxlength="255" aria-label="Specification value" class="form-control" placeholder="Value">
                                <button type="button" data-remove-row class="spec-remove" title="Remove this spec"><x-admin.icon name="x-mark" /></button>
                            </div>
                        </template>
                        <p class="help">Rows without a spec name are ignored when saving. Press Enter in a value to add the next row.</p>
                    </div>
                </section>

                {{-- Downloads --}}
                <section class="card">
                    <div class="card-header">
                        <h2><x-admin.icon name="arrow-down-tray" /> Downloads</h2>
                        <span class="muted small">Manuals, datasheets, brochures…</span>
                    </div>
                    <div class="card-body space-y-3">
                        <div data-documents-rows data-next-index="{{ $product->documents->count() }}" class="space-y-2">
                            @foreach ($product->documents as $index => $document)
                                <div class="doc-row" data-document-row>
                                    <input type="hidden" name="documents[{{ $index }}][id]" value="{{ $document->id }}">
                                    <x-admin.icon name="document-text" class="doc-icon" />
                                    <input type="text" name="documents[{{ $index }}][label]" value="{{ $document->label }}" maxlength="150" aria-label="Document {{ $loop->iteration }} label" placeholder="e.g. User Manual (PDF)" class="form-control">
                                    <a href="{{ asset('storage/'.$document->file_path) }}" target="_blank" class="link small nowrap">Current file</a>
                                    <input type="file" name="documents[{{ $index }}][file]" aria-label="Replace file for document {{ $loop->iteration }}" data-max-size="51200" class="{{ $fileInput }}">
                                    <input type="hidden" name="documents[{{ $index }}][remove]" value="0" data-remove-flag>
                                    <button type="button" data-remove-document class="spec-remove" title="Remove document"><x-admin.icon name="x-mark" /></button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" data-add-document-row class="add-row-btn"><x-admin.icon name="plus" /> Add document</button>

                        <template data-document-row-template>
                            <div class="doc-row" data-document-row>
                                <input type="hidden" name="documents[__INDEX__][id]" value="">
                                <x-admin.icon name="document-text" class="doc-icon" />
                                <input type="text" name="documents[__INDEX__][label]" maxlength="150" aria-label="New document label" placeholder="e.g. User Manual (PDF)" class="form-control">
                                <input type="file" name="documents[__INDEX__][file]" aria-label="New document file" data-max-size="51200" class="{{ $fileInput }}">
                                <input type="hidden" name="documents[__INDEX__][remove]" value="0" data-remove-flag>
                                <button type="button" data-remove-document class="spec-remove" title="Remove document"><x-admin.icon name="x-mark" /></button>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            {{-- ═════ Sidebar ═════ --}}
            <aside class="product-side">
                <section class="card">
                    <div class="card-header"><h2><x-admin.icon name="globe-alt" /> Publishing</h2></div>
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
                            <input type="number" name="sort_order" id="sort_order" min="0" max="9999" step="1" required value="{{ old('sort_order', $product->sort_order ?? 0) }}" class="form-control">
                            <p class="help mt-1">Lower numbers appear first.</p>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2><x-admin.icon name="currency-rupee" /> Pricing (INR)</h2></div>
                    <div class="card-body space-y-4">
                        <div>
                            <label for="price" class="form-label">Price <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-addon">₹</span>
                                <input type="number" step="0.01" min="0" name="price" id="price" max="99999999" required value="{{ old('price', $product->price) }}" class="input-bare" placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label for="sale_price" class="form-label">Sale price</label>
                            <div class="input-group">
                                <span class="input-addon">₹</span>
                                <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" max="99999999" value="{{ old('sale_price', $product->sale_price) }}" class="input-bare" placeholder="Leave empty if not on sale">
                            </div>
                        </div>
                        <div>
                            <label for="price_prefix" class="form-label">Price prefix</label>
                            <input type="text" name="price_prefix" id="price_prefix" maxlength="20" placeholder='e.g. "From"' value="{{ old('price_prefix', $product->price_prefix) }}" class="form-control">
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2><x-admin.icon name="document-currency" /> CRM & quotations</h2></div>
                    <div class="card-body space-y-4">
                        <p class="help">The price above is the standard list price on quotes.</p>
                        <div>
                            <label for="crm_type" class="form-label">Catalogue group</label>
                            <select name="crm_type" id="crm_type" class="form-control">
                                @foreach (\App\Models\Product::CRM_TYPES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('crm_type', $product->crm_type ?? 'camera') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="hsn_sac" class="form-label">HSN / SAC</label>
                                <input type="text" name="hsn_sac" id="hsn_sac" maxlength="8" inputmode="numeric" value="{{ old('hsn_sac', $product->hsn_sac) }}" class="form-control" placeholder="e.g. 85258900">
                            </div>
                            <div>
                                <label for="gst_rate" class="form-label">GST %</label>
                                <select name="gst_rate" id="gst_rate" class="form-control">
                                    @foreach ([0, 5, 12, 18, 28] as $rate)
                                        <option value="{{ $rate }}" @selected((int) old('gst_rate', $product->gst_rate ?? 18) === $rate)>{{ $rate }}%</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="floor_price" class="form-label">Floor (minimum) price</label>
                            <div class="input-group">
                                <span class="input-addon">₹</span>
                                <input type="number" step="0.01" min="0" name="floor_price" id="floor_price" max="99999999" value="{{ old('floor_price', $product->floor_price) }}" class="input-bare" placeholder="Quotes below this are flagged">
                            </div>
                        </div>
                        <div>
                            <label for="quote_description" class="form-label">Short description on quote PDF</label>
                            <textarea name="quote_description" id="quote_description" rows="2" maxlength="500" class="form-control">{{ old('quote_description', $product->quote_description) }}</textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3 items-end">
                            <div>
                                <label for="warranty_months" class="form-label">Warranty (months)</label>
                                <input type="number" name="warranty_months" id="warranty_months" min="0" max="120" value="{{ old('warranty_months', $product->warranty_months ?? 12) }}" class="form-control">
                            </div>
                            <label class="form-check"><input type="checkbox" name="requires_serial" value="1" @checked(old('requires_serial', $product->requires_serial))> Serial tracking</label>
                        </div>
                        <p class="help">PDF documents (up to 5 MB) are auto-attached to quotes as pamphlets.</p>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2><x-admin.icon name="photo" /> Images</h2></div>
                    <div class="card-body space-y-5">
                        <div>
                            <label for="image" class="form-label">Cover image (main photo)</label>
                            <div class="cover-preview" data-cover-preview>
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="">
                                @else
                                    <span class="cover-empty"><x-admin.icon name="photo" /> No image yet</span>
                                @endif
                            </div>
                            <input type="file" id="image" name="image" data-max-size="5120" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help" class="mt-2 {{ $fileInput }}" data-cover-input>
                            @if ($product->image)
                                <label class="form-check mt-2"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                            @endif
                            <p id="image-help" class="help mt-1">JPG, PNG or WebP · max 5 MB · at least 200 × 200 px. A white or plain background looks best.</p>
                        </div>

                        <div>
                            <label for="gallery" class="form-label">Gallery images (slideshow)</label>
                            <p id="gallery-help" class="help">Extra photos shown after the cover image. JPG, PNG or WebP · max 5 MB each · up to 12 images.</p>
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
                            <input type="file" id="gallery" name="gallery[]" data-max-size="5120" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="gallery-help" class="mt-2 {{ $fileInput }}" data-gallery-input>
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
                <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> {{ $product->exists ? 'Save changes' : 'Create product' }}</button>
            </div>
        </div>
    </form>
@endsection
