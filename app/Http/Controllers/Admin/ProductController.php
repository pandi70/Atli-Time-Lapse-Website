<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $filters = [
            'featured' => fn ($query) => $query->where('is_featured', true),
            'active' => fn ($query) => $query->where('is_active', true),
            'hidden' => fn ($query) => $query->where('is_active', false),
        ];
        $status = array_key_exists($request->query('status'), $filters) ? $request->query('status') : '';

        $searched = Product::query()->when($search, fn ($query) => $query->where(fn ($q) => $q
            ->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")));

        $products = (clone $searched)
            ->with('category')
            ->when($status, $filters[$status] ?? fn ($query) => $query)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
            'status' => $status,
            'statusLabels' => ['featured' => 'Featured', 'active' => 'Live', 'hidden' => 'Hidden'],
            // "All" = total; the other tabs overlap (a product can be featured and live), so pass the total separately.
            'statusCounts' => collect($filters)->map(fn ($filter) => $filter(clone $searched)->count())->all(),
            'allCount' => (clone $searched)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertDocumentsValid($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $data['gallery'] = $this->newGalleryPaths($request);
        $data['specs'] = $this->specsFromRequest($request);

        $product = Product::create($data);

        $this->syncDocuments($request, $product);

        return redirect()->route('admin.products.index')->with('status', 'Product created.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        $this->assertDocumentsValid($request);

        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($product->image ?? '');
            $data['image'] = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            Storage::disk('public')->delete($product->image ?? '');
            $data['image'] = null;
        }

        $remainingGallery = collect($product->gallery ?? [])
            ->reject(fn ($path) => in_array($path, $request->input('remove_gallery', []), true))
            ->values();

        collect($product->gallery ?? [])
            ->filter(fn ($path) => in_array($path, $request->input('remove_gallery', []), true))
            ->each(fn ($path) => Storage::disk('public')->delete($path));

        $data['gallery'] = $remainingGallery->merge($this->newGalleryPaths($request))->values()->all();
        $data['specs'] = $this->specsFromRequest($request);

        $product->update($data);

        $this->syncDocuments($request, $product);

        return redirect()->route('admin.products.index')->with('status', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Storage::disk('public')->delete($product->image ?? '');
        Storage::disk('public')->delete($product->gallery ?? []);
        $product->documents->each(fn (ProductDocument $document) => Storage::disk('public')->delete($document->file_path));

        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Product deleted.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->pluck('name', 'id'),
            'specTemplates' => Product::SPEC_TEMPLATES,
            // Every spec name used on any product, offered as suggestions while typing.
            'specSuggestions' => Product::pluck('specs')
                ->flatMap(fn ($specs) => array_keys($specs ?? []))
                ->merge(collect(Product::SPEC_TEMPLATES)->flatMap(fn ($template) => array_keys($template['specs'])))
                ->unique()
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
        ];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'slug' => ['required', 'string', 'min:2', 'max:150', 'regex:'.FormRules::SLUG, Rule::unique('products', 'slug')->ignore($product?->id)],
            'sku' => ['nullable', 'string', 'max:50', 'regex:'.FormRules::SKU, Rule::unique('products', 'sku')->ignore($product?->id)],
            'price_prefix' => ['nullable', 'string', 'max:20'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'sale_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'lt:price'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:20000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200'],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string', 'max:255'],
            'specs_keys' => ['nullable', 'array', 'max:60'],
            'specs_keys.*' => ['nullable', 'string', 'max:100'],
            'specs_values' => ['nullable', 'array', 'max:60'],
            'specs_values.*' => ['nullable', 'string', 'max:255'],
            'documents' => ['nullable', 'array', 'max:20'],
            'documents.*.label' => ['nullable', 'string', 'max:150'],
            'documents.*.file' => ['nullable', 'file', 'mimes:pdf,zip,doc,docx,xls,xlsx,jpg,jpeg,png,apk,exe,dmg', 'max:51200'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            // CRM product master (FR-4.2)
            'crm_type' => ['sometimes', 'required', Rule::in(array_keys(Product::CRM_TYPES))],
            'hsn_sac' => ['nullable', 'string', 'regex:/^[0-9]{4,8}$/'],
            'gst_rate' => ['sometimes', 'required', Rule::in([0, 5, 12, 18, 28])],
            'floor_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'lte:price'],
            'quote_description' => ['nullable', 'string', 'max:500'],
            'warranty_months' => ['sometimes', 'required', 'integer', 'min:0', 'max:120'],
            'documents.*.is_pamphlet' => ['nullable', 'boolean'],
        ], FormRules::messages() + [
            'hsn_sac.regex' => 'HSN/SAC codes are 4 to 8 digits.',
            'floor_price.lte' => 'The floor (minimum) price cannot be higher than the list price.',
            'sale_price.lt' => 'The sale price must be lower than the regular price.',
            'image.dimensions' => 'The cover image must be at least 200 × 200 pixels.',
            'documents.*.file.mimes' => 'Documents must be PDF, ZIP, Word, Excel, image or installer files.',
            'documents.*.file.max' => 'Each document may not be larger than 50 MB.',
        ], [
            'category_id' => 'category', 'sku' => 'SKU', 'specs_keys.*' => 'spec name', 'specs_values.*' => 'spec value',
            'gallery.*' => 'gallery image', 'documents.*.label' => 'document label', 'documents.*.file' => 'document file',
        ]) + [
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'requires_serial' => $request->boolean('requires_serial'),
        ];
    }

    private function newGalleryPaths(Request $request): array
    {
        return collect($request->file('gallery', []))
            ->filter()
            ->map(fn ($file) => $file->store('products/gallery', 'public'))
            ->values()
            ->all();
    }

    private function specsFromRequest(Request $request): array
    {
        $keys = $request->input('specs_keys', []);
        $values = $request->input('specs_values', []);

        $specs = [];

        foreach ($keys as $index => $key) {
            $key = trim((string) $key);

            if ($key === '') {
                continue;
            }

            $specs[$key] = trim((string) ($values[$index] ?? ''));
        }

        return $specs;
    }

    private function assertDocumentsValid(Request $request): void
    {
        $rows = $request->input('documents', []);
        $files = $request->file('documents', []);
        $errors = [];

        foreach ($rows as $index => $row) {
            if ((bool) ($row['remove'] ?? false)) {
                continue;
            }

            $hasLabel = trim((string) ($row['label'] ?? '')) !== '';
            $hasFile = isset($files[$index]['file']);
            $hasExisting = ! empty($row['id']);

            if (! $hasLabel && ! $hasFile && ! $hasExisting) {
                continue;
            }

            if (! $hasLabel) {
                $errors["documents.{$index}.label"] = 'Each document needs a label.';
            }

            if (! $hasFile && ! $hasExisting) {
                $errors["documents.{$index}.file"] = 'Each new document needs a file.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function syncDocuments(Request $request, Product $product): void
    {
        $rows = $request->input('documents', []);
        $files = $request->file('documents', []);

        foreach ($rows as $index => $row) {
            $id = $row['id'] ?? null;
            $label = trim((string) ($row['label'] ?? ''));
            $remove = (bool) ($row['remove'] ?? false);
            $file = $files[$index]['file'] ?? null;

            $existing = $id ? $product->documents()->find($id) : null;

            if ($remove) {
                if ($existing) {
                    Storage::disk('public')->delete($existing->file_path);
                    $existing->delete();
                }

                continue;
            }

            if (! $label && ! $file && ! $existing) {
                continue;
            }

            $filePath = $existing?->file_path;

            if ($file) {
                if ($existing) {
                    Storage::disk('public')->delete($existing->file_path);
                }

                $filePath = $file->store('product-documents', 'public');
            }

            // Quote pamphlets must be PDFs of at most 5 MB (FR-4.3).
            $isPdf = str_ends_with(strtolower((string) $filePath), '.pdf')
                && (! $file || ($file->getSize() <= 5 * 1024 * 1024 && $file->getMimeType() === 'application/pdf'));
            $attributes = [
                'label' => $label, 'file_path' => $filePath, 'sort_order' => $index,
                'is_pamphlet' => $isPdf && (bool) ($row['is_pamphlet'] ?? true),
            ];

            if ($existing) {
                $existing->update($attributes);
            } else {
                $product->documents()->create($attributes);
            }
        }
    }
}
