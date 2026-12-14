<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $entity = $request->string('entity')->toString();
        $action = $request->string('action')->trim()->toString();
        $userId = $request->integer('user_id') ?: null;

        return view('admin.crm.audit', [
            'logs' => AuditLog::with('user')
                ->when($entity, fn ($q) => $q->where('entity_type', $entity))
                ->when($request->integer('entity_id'), fn ($q) => $q->where('entity_id', $request->integer('entity_id')))
                ->when($action, fn ($q) => $q->where('action', 'like', "%{$action}%"))
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->latest('id')
                ->paginate(40)
                ->withQueryString(),
            'entities' => AuditLog::query()->whereNotNull('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type'),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'filters' => compact('entity', 'action', 'userId'),
        ]);
    }
}
