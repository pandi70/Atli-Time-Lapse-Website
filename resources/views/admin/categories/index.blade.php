@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
    <x-admin.index-header icon="squares-2x2" title="Categories" :count="$categories->total()"
        :create-route="route('admin.categories.create')" create-label="New Category" />

    <div class="card">
        <div class="list-head">
            <x-admin.toolbar :search="$search" placeholder="Search categories…" />
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Name</th><th>Slug</th><th>Sort order</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="muted">{{ $categories->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('admin.categories.edit', $category) }}">{{ $category->name }}</a></td>
                            <td class="muted">{{ $category->slug }}</td>
                            <td>{{ $category->sort_order }}</td>
                            <td class="nowrap" style="text-align:right">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-edit btn-sm" title="Edit"><x-admin.icon name="pencil" /></a>
                                <x-admin.delete-button :action="route('admin.categories.destroy', $category)" message="Delete this category and all of its products? This cannot be undone." />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><x-admin.icon name="squares-2x2" />No categories yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $categories->links('admin.partials.pagination') }}
    </div>
@endsection
