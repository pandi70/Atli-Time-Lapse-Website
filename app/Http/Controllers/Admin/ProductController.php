<?php

namespace App\Http\Controllers\Admin;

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

        $products = Product::query()
            ->with('category')
            ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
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
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product?->id)],
            'sku' => ['nullable', 'string', 'max:255'],
            'price_prefix' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:5120'],
            'gallery.*' => ['nullable', 'image', 'max:5120'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string'],
            'sort_order' => ['required', 'integer'],
        ]) + [
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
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

            $attributes = ['label' => $label, 'file_path' => $filePath, 'sort_order' => $index];

            if ($existing) {
                $existing->update($attributes);
            } else {
                $product->documents()->create($attributes);
            }
        }
    }
}
