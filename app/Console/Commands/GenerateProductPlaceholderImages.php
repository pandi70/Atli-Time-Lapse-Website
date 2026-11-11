<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateProductPlaceholderImages extends Command
{
    protected $signature = 'products:generate-placeholder-images {--force : Regenerate even if a product already has an image}';

    protected $description = 'Generate original layered SVG placeholder graphics for products missing a real photo';

    /**
     * Muted, premium accent per category. Camera body stays a consistent charcoal
     * across every product; only this accent (lens ring + status dot) varies.
     *
     * @var array<string, string>
     */
    private array $accents = [
        'construction-cameras' => '#b45309',
        'compact-4k-cameras' => '#0f766e',
        'outdoor-cameras' => '#166534',
        'budget-cameras' => '#a16207',
        'accessories' => '#57534e',
    ];

    public function handle(): int
    {
        $products = Product::with('category')->get();
        $force = (bool) $this->option('force');
        $generated = 0;

        foreach ($products as $product) {
            if ($product->image && ! $force) {
                continue;
            }

            $accent = $this->accents[$product->category?->slug] ?? $this->accents['accessories'];
            $svg = $this->buildSvg($product->name, $accent);

            $path = 'products/'.$product->slug.'.svg';
            Storage::disk('public')->put($path, $svg);

            $product->update(['image' => $path]);
            $generated++;
        }

        $this->info("Generated {$generated} placeholder image(s).");

        return self::SUCCESS;
    }

    private function buildSvg(string $name, string $accent): string
    {
        $label = e($this->wrapLabel($name)->first());
        $gradId = 'body-'.substr(md5($name), 0, 8);
        $lensId = 'lens-'.substr(md5($name), 0, 8);

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400">
            <defs>
                <linearGradient id="{$gradId}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#44403c" />
                    <stop offset="1" stop-color="#1c1917" />
                </linearGradient>
                <radialGradient id="{$lensId}" cx="0.35" cy="0.35" r="0.75">
                    <stop offset="0" stop-color="#78716c" />
                    <stop offset="0.7" stop-color="#292524" />
                    <stop offset="1" stop-color="#0c0a09" />
                </radialGradient>
                <linearGradient id="bg-{$gradId}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fafaf9" />
                    <stop offset="1" stop-color="#f0efed" />
                </linearGradient>
                <filter id="shadow-{$gradId}" x="-50%" y="-50%" width="200%" height="200%">
                    <feGaussianBlur in="SourceGraphic" stdDeviation="10" />
                </filter>
            </defs>

            <rect width="400" height="400" fill="url(#bg-{$gradId})" />

            <ellipse cx="200" cy="272" rx="88" ry="14" fill="#000000" opacity="0.12" filter="url(#shadow-{$gradId})" />

            <g transform="translate(200,168)">
                <rect x="-82" y="-46" width="164" height="104" rx="18" fill="url(#{$gradId})" stroke="#57534e" stroke-width="1" />
                <rect x="-82" y="-46" width="164" height="3" rx="1.5" fill="#78716c" opacity="0.4" />

                <rect x="34" y="-68" width="42" height="26" rx="6" fill="url(#{$gradId})" stroke="#57534e" stroke-width="1" />

                <circle cx="0" cy="10" r="40" fill="{$accent}" opacity="0.16" />
                <circle cx="0" cy="10" r="40" fill="none" stroke="{$accent}" stroke-width="2.5" />
                <circle cx="0" cy="10" r="30" fill="url(#{$lensId})" />
                <ellipse cx="-10" cy="0" rx="8" ry="5" fill="#ffffff" opacity="0.25" />

                <circle cx="-58" cy="-28" r="4.5" fill="{$accent}" />
            </g>

            <line x1="170" y1="318" x2="230" y2="318" stroke="{$accent}" stroke-width="2" />
            <text x="200" y="342" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="17" fill="#292524">{$label}</text>
        </svg>
        SVG;
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function wrapLabel(string $name): \Illuminate\Support\Collection
    {
        return collect([strlen($name) > 30 ? substr($name, 0, 28).'…' : $name]);
    }
}
