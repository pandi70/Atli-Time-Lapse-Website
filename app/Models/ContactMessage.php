<?php

namespace App\Models;

use App\Models\Concerns\InboxItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ContactMessage extends Model
{
    use InboxItem;

    public const STATUSES = ['new' => 'New', 'replied' => 'Replied', 'closed' => 'Closed'];

    protected $fillable = ['name', 'first_name', 'last_name', 'phone', 'email', 'message', 'source', 'status', 'admin_notes'];

    public function inboxTitle(): string
    {
        return $this->name;
    }

    public function inboxSubtitle(): string
    {
        return $this->email;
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
            'Sent from' => $this->source === 'footer' ? 'Website footer form' : 'Contact page',
        ];
    }
}
