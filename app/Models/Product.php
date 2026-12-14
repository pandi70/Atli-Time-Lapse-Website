<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    /**
     * Ready-made spec lists for the admin product form: template => [spec name => example value].
     * Examples are shown as placeholders only; they are never saved unless the admin types a value.
     */
    public const SPEC_TEMPLATES = [
        'camera' => [
            'label' => 'Time-lapse camera',
            'icon' => 'camera',
            'specs' => [
                'Resolution' => '4K UHD (3840 × 2160) / 1080P FHD',
                'Image sensor' => '1/2.8" Sony STARVIS CMOS, 8 MP',
                'Field of view' => '110° (distortion < 2%)',
                'Connectivity' => 'Dual-band Wi-Fi 5 (2.4 / 5 GHz)',
                'Live view' => 'Supported',
                'Cloud sync' => 'Google Drive / FTP',
                'Capture interval' => '1 second to 24 hours',
                'Schedule' => 'Up to 6 time slots per day',
                'Weatherproof' => 'IP67, aluminium alloy housing',
                'Power input' => 'DC 12V ⎓ 2A (adapter included)',
                'Backup battery' => '10,500 mAh built-in Li-ion',
                'Storage' => 'microSD up to 512 GB',
                'Operating temperature' => '-10°C to 50°C',
                'Weight' => '1,015 g',
                'Dimensions' => '75 × 83 × 295 mm',
                'Apps' => 'ATLI Cam+ (iOS, Android), ATLI Desk (Windows, macOS)',
                'In the box' => 'Camera, wall mount, power adapter, user manual',
                'Warranty' => '1 year',
            ],
        ],
        'accessory' => [
            'label' => 'Accessory / mount',
            'icon' => 'wrench',
            'specs' => [
                'Material' => 'Aluminium alloy & 304 stainless steel',
                'Mounting thread' => '1/4"-20',
                'Clamping range' => '15-55 mm',
                'Load capacity' => 'Up to 3 kg',
                'Rotation' => '360° horizontal, 90° tilt',
                'Compatible with' => 'ATL4500G, ATL4500, ATL3500',
                'Dimensions' => '120 × 60 × 40 mm',
                'Weight' => '250 g',
                'Warranty' => '1 year',
            ],
        ],
        'router' => [
            'label' => '4G router / network',
            'icon' => 'wifi',
            'specs' => [
                'Wireless standard' => '802.11b/g/n, 300 Mbps MIMO',
                'SIM type' => 'Nano SIM',
                'Max connected devices' => '32',
                'Coverage range' => '~25 m',
                'Power input' => 'DC 12V / 1A',
                'Housing' => 'IP65 weatherproof',
                'Operating temperature' => '-30°C to 45°C',
                'Warranty' => '1 year',
            ],
        ],
    ];

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'sku',
        'crm_type',
        'hsn_sac',
        'gst_rate',
        'price',
        'sale_price',
        'floor_price',
        'quote_description',
        'requires_serial',
        'warranty_months',
        'price_prefix',
        'short_description',
        'description',
        'specs',
        'image',
        'gallery',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'specs' => 'array',
        'gallery' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'floor_price' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'requires_serial' => 'boolean',
    ];

    /** CRM catalogue groups (FR-4.1). */
    public const CRM_TYPES = [
        'camera' => 'Hardware camera',
        'accessory' => 'Accessory',
        'service' => 'Service / misc',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProductDocument::class)->orderBy('sort_order');
    }

    /** Datasheets that are auto-attached to quotes containing this product (FR-4.4). */
    public function pamphlets(): HasMany
    {
        return $this->hasMany(ProductDocument::class)->where('is_pamphlet', true)->orderBy('sort_order');
    }

    /** Standard list price used on quotes. */
    public function listPrice(): float
    {
        return (float) $this->price;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The cover image followed by any gallery images, for use in a slideshow.
     *
     * @return array<int, string>
     */
    public function getAllImagesAttribute(): array
    {
        return collect([$this->image])
            ->merge($this->gallery ?? [])
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Price display in Indian rupees with Indian digit grouping: 325400 → "₹3,25,400".
     * Paise are only shown when the amount isn't a whole number.
     */
    public static function money(float|int|string|null $amount, int $decimals = 0): string
    {
        $amount = round((float) $amount, 2);
        $negative = $amount < 0;
        $amount = abs($amount);

        $whole = (string) (int) floor($amount);
        $fraction = $amount - floor($amount);

        // Last three digits, then groups of two (lakh, crore).
        if (strlen($whole) > 3) {
            $head = substr($whole, 0, -3);
            $whole = preg_replace('/\B(?=(\d{2})+$)/', ',', $head).','.substr($whole, -3);
        }

        $paise = ($decimals > 0 || $fraction > 0.004)
            ? '.'.str_pad((string) round($fraction * 100), 2, '0', STR_PAD_LEFT)
            : '';

        return ($negative ? '-' : '').'₹'.$whole.$paise;
    }
}
