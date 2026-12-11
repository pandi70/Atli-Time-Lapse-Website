<?php

namespace App\Models;

use App\Models\Concerns\InboxItem;
use Illuminate\Database\Eloquent\Model;

class PartnerApplication extends Model
{
    use InboxItem;

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];

    public const PARTNER_TYPES = ['Distributor', 'Reseller', 'System Integrator', 'Other'];

    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'phone',
        'business_email',
        'company_name',
        'website',
        'region',
        'partner_type',
        'message',
        'status',
        'admin_notes',
    ];

    public function inboxTitle(): string
    {
        return $this->company_name;
    }

    public function inboxSubtitle(): string
    {
        return $this->name.' · '.$this->region;
    }

    public function replyEmail(): string
    {
        return $this->business_email;
    }

    public function inboxBody(): ?string
    {
        return $this->message;
    }

    public function detailFields(): array
    {
        return [
            'Name' => $this->name,
            'Email' => $this->business_email,
            'Mobile' => $this->phone,
            'Company' => $this->company_name,
            'Website' => $this->website,
            'Region' => $this->region,
            'Partner type' => $this->partner_type,
        ];
    }
}
