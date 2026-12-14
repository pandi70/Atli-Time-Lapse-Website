<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportBatch extends Model
{
    protected $fillable = ['target', 'dataset', 'from_date', 'to_date', 'record_count', 'file_name', 'included_previously_exported', 'created_by'];

    protected $casts = ['from_date' => 'date', 'to_date' => 'date', 'included_previously_exported' => 'boolean'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
