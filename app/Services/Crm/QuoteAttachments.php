<?php

namespace App\Services\Crm;

use App\Models\CrmSetting;
use App\Models\ProductDocument;
use App\Models\Quote;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Pamphlet auto-attachment for quotes (FR-4.4, EC-06, EC-07).
 */
class QuoteAttachments
{
    /**
     * @return array{
     *   pamphlets: array<int, array{key: string, name: string, disk: string, path: string, size: int, excluded: bool, product: ?string}>,
     *   custom: array<int, array{key: string, name: string, disk: string, path: string, size: int}>,
     *   missing: array<int, string>
     * }
     */
    public function resolve(Quote $quote): array
    {
        $quote->loadMissing('items.product.pamphlets');
        $excluded = $quote->attachment_settings['excluded'] ?? [];

        $pamphlets = [];
        $missing = [];
        foreach ($quote->items as $item) {
            $product = $item->product;
            if (! $product) {
                continue;
            }
            if ($product->pamphlets->isEmpty()) {
                $missing[$item->sku_code ?: $product->name] = true;
            }
            foreach ($product->pamphlets as $doc) {
                $key = 'doc:'.$doc->id;
                // Deduplicate: the same file linked to two models is attached once.
                if (isset($pamphlets[$doc->file_path])) {
                    continue;
                }
                $pamphlets[$doc->file_path] = [
                    'key' => $key, 'name' => $this->fileName($doc->label, $doc->file_path), 'disk' => 'public',
                    'path' => $doc->file_path, 'size' => $this->size('public', $doc->file_path),
                    'excluded' => in_array($key, $excluded, true), 'product' => $product->name,
                ];
            }
        }

        foreach (CrmSetting::current()->global_brochures ?? [] as $i => $brochure) {
            $key = 'global:'.$i;
            $pamphlets[$brochure['path']] ??= [
                'key' => $key, 'name' => $this->fileName($brochure['name'], $brochure['path']), 'disk' => config('crm.disk'),
                'path' => $brochure['path'], 'size' => $this->size(config('crm.disk'), $brochure['path']),
                'excluded' => in_array($key, $excluded, true), 'product' => null,
            ];
        }

        $custom = [];
        foreach ($quote->attachment_settings['custom'] ?? [] as $i => $file) {
            $custom[] = [
                'key' => 'custom:'.$i, 'name' => $file['name'], 'disk' => config('crm.disk'),
                'path' => $file['path'], 'size' => $this->size(config('crm.disk'), $file['path']),
            ];
        }

        return ['pamphlets' => array_values($pamphlets), 'custom' => $custom, 'missing' => array_keys($missing)];
    }

    /**
     * Files to attach and links to list in the body. When everything together exceeds the
     * SMTP budget, the quote PDF (and custom files) stay attached and pamphlets become
     * signed download links (EC-06).
     *
     * @return array{files: array<int, array{disk: string, path: string, name: string}>, links: array<int, array{name: string, url: string}>, oversize: bool}
     */
    public function plan(Quote $quote, array $pdf): array
    {
        $resolved = $this->resolve($quote);
        $pamphlets = array_values(array_filter($resolved['pamphlets'], fn ($p) => ! $p['excluded']));
        $total = $this->size($pdf['disk'], $pdf['path'])
            + array_sum(array_column($resolved['custom'], 'size'))
            + array_sum(array_column($pamphlets, 'size'));
        $oversize = $total > config('crm.max_attachment_mb', 15) * 1024 * 1024;

        $files = [$pdf];
        foreach ($resolved['custom'] as $file) {
            $files[] = ['disk' => $file['disk'], 'path' => $file['path'], 'name' => $file['name']];
        }

        $links = [];
        foreach ($pamphlets as $p) {
            if ($oversize) {
                $links[] = ['name' => $p['name'], 'url' => URL::temporarySignedRoute(
                    'crm.files.download', now()->addDays(config('crm.pamphlet_link_days', 30)),
                    ['disk' => $p['disk'], 'path' => encrypt($p['path']), 'name' => $p['name']],
                )];
            } else {
                $files[] = ['disk' => $p['disk'], 'path' => $p['path'], 'name' => $p['name']];
            }
        }

        return ['files' => $files, 'links' => $links, 'oversize' => $oversize];
    }

    private function size(string $disk, string $path): int
    {
        try {
            return Storage::disk($disk)->exists($path) ? (int) Storage::disk($disk)->size($path) : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function fileName(string $label, string $path): string
    {
        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';
        $base = trim(preg_replace('/[^A-Za-z0-9 _.\-]+/', '', $label)) ?: 'brochure';

        return str_ends_with(strtolower($base), '.'.strtolower($ext)) ? $base : $base.'.'.$ext;
    }
}
