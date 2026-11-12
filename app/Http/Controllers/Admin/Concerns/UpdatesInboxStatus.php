<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Status + internal notes update used by the read-only inbox detail pages.
 */
trait UpdatesInboxStatus
{
    protected function applyInboxUpdate(Request $request, Model $item): void
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys($item::statuses()))],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        // Quick status buttons only send the status; keep existing notes in that case.
        if (! $request->has('admin_notes')) {
            unset($data['admin_notes']);
        }

        $item->update($data);
    }
}
