<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\UpdatesInboxStatus;
use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use App\Support\AdminInbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Quote requests come from the public "Request a quote" form and are read-only here:
 * admins can view, reply, change status / notes and delete, but not edit the submission.
 */
class QuoteRequestController extends Controller
{
    use UpdatesInboxStatus;

    public function index(Request $request): View
    {
        AdminInbox::rememberListUrl('quote-requests');
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, QuoteRequest::statuses()) ? $status : '';

        $quoteRequests = QuoteRequest::query()
            ->with('product')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('company_name', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('business_email', 'like', "%{$search}%")))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.quote-requests.index', [
            'quoteRequests' => $quoteRequests,
            'search' => $search,
            'status' => $status,
            'statusCounts' => QuoteRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
        ]);
    }

    public function show(QuoteRequest $quoteRequest): View
    {
        return view('admin.inbox.show', [
            'key' => 'quote-requests',
            'source' => AdminInbox::source('quote-requests'),
            'item' => $quoteRequest->load('product'),
        ]);
    }

    public function updateStatus(Request $request, QuoteRequest $quoteRequest): RedirectResponse
    {
        $this->applyInboxUpdate($request, $quoteRequest);

        return back()->with('status', 'Quote request updated.');
    }

    public function destroy(QuoteRequest $quoteRequest): RedirectResponse
    {
        $quoteRequest->delete();

        return redirect()->route('admin.quote-requests.index')->with('status', 'Quote request deleted.');
    }
}
