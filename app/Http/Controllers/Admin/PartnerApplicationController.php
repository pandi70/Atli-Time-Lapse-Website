<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\UpdatesInboxStatus;
use App\Http\Controllers\Controller;
use App\Models\PartnerApplication;
use App\Support\AdminInbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Partner applications come from the public "Become a partner" form and are read-only here:
 * admins can view, reply, change status / notes and delete, but not edit the submission.
 */
class PartnerApplicationController extends Controller
{
    use UpdatesInboxStatus;

    public function index(Request $request): View
    {
        AdminInbox::rememberListUrl('partner-applications');
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, PartnerApplication::statuses()) ? $status : '';

        $applications = PartnerApplication::query()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('company_name', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('business_email', 'like', "%{$search}%")))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.partner-applications.index', [
            'applications' => $applications,
            'search' => $search,
            'status' => $status,
            'statusCounts' => PartnerApplication::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
        ]);
    }

    public function show(PartnerApplication $partnerApplication): View
    {
        return view('admin.inbox.show', [
            'key' => 'partner-applications',
            'source' => AdminInbox::source('partner-applications'),
            'item' => $partnerApplication,
        ]);
    }

    public function updateStatus(Request $request, PartnerApplication $partnerApplication): RedirectResponse
    {
        $this->applyInboxUpdate($request, $partnerApplication);

        return back()->with('status', 'Partner application updated.');
    }

    public function destroy(PartnerApplication $partnerApplication): RedirectResponse
    {
        $partnerApplication->delete();

        return redirect()->route('admin.partner-applications.index')->with('status', 'Partner application deleted.');
    }
}
