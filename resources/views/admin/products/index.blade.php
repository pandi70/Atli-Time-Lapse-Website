@extends('admin.layouts.app')

@section('title', 'Products')

@section('content')
    <x-admin.index-header icon="camera" title="Products" :count="$products->total()"
        :create-route="route('admin.products.create')" create-label="New Product" />

    <div class="card">
        <div class="list-head">
            <x-admin.status-tabs :statuses="$statusLabels" :counts="$statusCounts" :current="$status" :total="$allCount" />
            <x-admin.toolbar :search="$search" placeholder="Search products by name or SKU…" />
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th></th><th>Name</th><th>Category</th><th>Price</th><th>Sale price</th><th>Featured</th><th>Active</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td class="muted">{{ $products->firstItem() + $loop->index }}</td>
                            <td>
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="" class="thumb">
                                @else
                                    <span class="thumb-empty"><x-admin.icon name="photo" /></span>
                                @endif
                            </td>
                            <td><a class="link" href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a></td>
                            <td><span class="badge badge-blue">{{ $product->category->name }}</span></td>
                            <td class="nowrap">{{ \App\Models\Product::money($product->price) }}</td>
                            <td class="nowrap muted">{{ $product->sale_price ? \App\Models\Product::money($product->sale_price) : '—' }}</td>
                            <td>
                                @if ($product->is_featured)
                                    <span class="badge badge-yellow">Featured</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'Active' : 'Hidden' }}</span>
                            </td>
                            <td class="nowrap" style="text-align:right">
                                <a href="{{ route('products.show', $product) }}" target="_blank" class="btn btn-light btn-sm" title="View on site"><x-admin.icon name="eye" /></a>
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-edit btn-sm" title="Edit"><x-admin.icon name="pencil" /></a>
                                <x-admin.delete-button :action="route('admin.products.destroy', $product)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><x-admin.icon name="camera" />No products yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $products->links('admin.partials.pagination') }}
    </div>
@endsection
