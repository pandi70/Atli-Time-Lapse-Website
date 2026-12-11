<?php

namespace App\Models;

use App\Models\Concerns\InboxItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ServiceRequest extends Model
{
    use InboxItem;

    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'];

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'phone', 'request_type', 'model', 'serial_number', 'location', 'message', 'status', 'admin_notes',
    ];

    public function inboxTitle(): string
    {
        return $this->name;
    }

    public function inboxSubtitle(): string
    {
        return $this->request_type;
    }

    public function inboxSnippet(): ?string
    {
        return Str::limit($this->message, 110);
    }

    public function inboxBody(): ?string
    {
        return $this->message;
    }

    public function replyEmail(): string
    {
        return $this->email;
    }

    public function detailFields(): array
    {
        return [
            'Name' => $this->name,
            'Email' => $this->email,
            'Mobile' => $this->phone,
            'Request type' => $this->request_type,
            'Camera model' => $this->model,
            'Serial number' => $this->serial_number,
            'Site location' => $this->location,
        ];
    }
}
