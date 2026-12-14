<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * EC-19 / FR-2P-1.3: direct URL / ID access outside the user's territory returns 403
 * and records a security event in the audit log.
 */
trait AuthorizesCrmRecords
{
    protected function authorizeRecord(Model $record): void
    {
        if (method_exists($record, 'isVisibleTo') && ! $record->isVisibleTo(auth()->user())) {
            AuditLog::record('security.forbidden_access', $record, [], ['url' => request()->fullUrl(), 'method' => request()->method()]);
            abort(403, 'This record is outside your territory.');
        }
    }
}
