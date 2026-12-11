<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name',
        'tagline',
        'logo_path',
        'favicon_path',
        'support_email',
        'sales_email',
        'phone',
        'phone_dial',
        'whatsapp',
        'address',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'linkedin_url',
        'gtm_id',
        'mail_mailer',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
        'mail_from_name',
    ];

    protected $casts = [
        'mail_password' => 'encrypted',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    /**
     * The number tel: links dial. Uses the explicit dial number when set; otherwise the display
     * phone without any bracketed vanity part, so "1800-123-5376 (2854-ATLI)" dials 18001235376.
     * Pauses (,) and waits (;) for extensions are kept.
     */
    public function dialNumber(): ?string
    {
        $source = $this->phone_dial ?: preg_replace('/\(.*?\)/', '', (string) $this->phone);
        $dial = preg_replace('/[^\d+,;]/', '', (string) $source);

        return $dial !== '' ? $dial : null;
    }
}
