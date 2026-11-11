<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerApplication extends Model
{
    protected $fillable = [
        'name',
        'business_email',
        'company_name',
        'website',
        'region',
        'partner_type',
        'message',
        'status',
    ];
}
