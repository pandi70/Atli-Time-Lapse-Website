@props(['po', 'label' => null])
{{-- Opens the customer's PO document in a new tab: a PDF icon for PDFs, an image icon for JPG/PNG scans. --}}
@php
    $isPdf = strtolower(pathinfo((string) ($po->file_path ?: $po->file_name), PATHINFO_EXTENSION)) === 'pdf';
    $title = 'Open PO document'.($isPdf ? ' (PDF)' : ' (image)').': '.$po->po_number;
@endphp
<a href="{{ route('admin.crm.purchase-orders.file', $po) }}" target="_blank" rel="noopener" {{ $attributes->merge(['class' => 'btn btn-light btn-sm po-file']) }} title="{{ $title }}" aria-label="{{ $title }}">
    <x-admin.icon :name="$isPdf ? 'fa-file-pdf' : 'fa-file-image'" class="{{ $isPdf ? 'is-pdf' : 'is-image' }}" />@if ($label) {{ $label }}@endif
</a>
