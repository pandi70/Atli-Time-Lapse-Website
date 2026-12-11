<?php

namespace App\Models;

use App\Models\Concerns\InboxItem;
use Illuminate\Database\Eloquent\Model;

class WarrantyRegistration extends Model
{
    use InboxItem;

    public const STATUSES = ['new' => 'New', 'verified' => 'Verified', 'rejected' => 'Rejected'];

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'phone', 'company', 'model', 'serial_number', 'purchase_date', 'purchased_from',
        'invoice_number', 'status', 'admin_notes',
    ];

    protected function casts(): array
    {
        return ['purchase_date' => 'date'];
    }

    public function inboxTitle(): string
    {
        return $this->model.' · '.$this->serial_number;
    }

    public function inboxSubtitle(): string
    {
        return $this->name.($this->company ? ' · '.$this->company : '');
    }

    public function inboxSnippet(): ?string
    {
        return 'Purchased '.$this->purchase_date?->format('d M Y').' from '.$this->purchased_from;
    }

    public function replyEmail(): string
    {
        return $this->email;
    }

    public function detailFields(): array
    {
        return [
            'Name' => $this->name,
            'Company' => $this->company,
            'Email' => $this->email,
            'Mobile' => $this->phone,
            'Camera model' => $this->model,
            'Serial number' => $this->serial_number,
            'Purchase date' => $this->purchase_date?->format('d M Y'),
            'Purchased from' => $this->purchased_from,
            'Invoice number' => $this->invoice_number,
        ];
    }
}
