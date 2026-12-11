<?php

namespace App\Models;

use App\Models\Concerns\InboxItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteRequest extends Model
{
    use InboxItem;

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];

    protected $fillable = [
        'first_name',
        'last_name',
        'business_email',
        'phone',
        'company_name',
        'product_id',
        'quantity',
        'country',
        'city',
        'postal_code',
        'requirements',
        'status',
        'admin_notes',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inboxTitle(): string
    {
        return $this->company_name;
    }

    public function inboxSubtitle(): string
    {
        return trim($this->first_name.' '.$this->last_name).' · '.($this->product?->name ?? 'General enquiry');
    }

    public function replyEmail(): string
    {
        return $this->business_email;
    }

    public function inboxBody(): ?string
    {
        return $this->requirements;
    }

    public function detailFields(): array
    {
        return [
            'Name' => trim($this->first_name.' '.$this->last_name),
            'Email' => $this->business_email,
            'Mobile' => $this->phone,
            'Company' => $this->company_name,
            'Product of interest' => $this->product?->name ?? 'General enquiry',
            'Estimated quantity' => $this->quantity,
            'Country / region' => $this->country,
            'City' => $this->city,
            'Postal code' => $this->postal_code,
        ];
    }
}
