@extends('admin.layouts.app')

@section('title', 'Regions')

@section('content')
    <x-admin.index-header icon="globe-alt" title="Regions" :count="$regions->total()"
        :create-route="route('admin.regions.create')" create-label="New Region" />

    <div class="card">
        <div class="list-head">
            <x-admin.toolbar :search="$search" placeholder="Search regions…" />
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Name</th><th>Sort order</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($regions as $region)
                        <tr>
                            <td class="muted">{{ $regions->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('admin.regions.edit', $region) }}">{{ $region->name }}</a></td>
                            <td>{{ $region->sort_order }}</td>
                            <td><span class="badge {{ $region->is_active ? 'badge-green' : 'badge-gray' }}">{{ $region->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="nowrap" style="text-align:right">
                                <a href="{{ route('admin.regions.edit', $region) }}" class="btn btn-edit btn-sm" title="Edit"><x-admin.icon name="pencil" /></a>
                                <x-admin.delete-button :action="route('admin.regions.destroy', $region)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty"><x-admin.icon name="globe-alt" />No regions yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $regions->links('admin.partials.pagination') }}
    </div>
@endsection
