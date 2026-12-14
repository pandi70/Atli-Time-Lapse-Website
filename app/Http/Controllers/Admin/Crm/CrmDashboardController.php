<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadEmail;
use App\Models\Quote;
use App\Support\Crm\India;
use App\Support\Crm\Pipeline;
use App\Support\Crm\Priority;
use App\Support\Crm\Sla;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CrmDashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $tz = config('crm.display_timezone');
        $all = Lead::visibleTo($user)->with(['items', 'activeQuote', 'state'])->get();
        $open = $all->reject(fn (Lead $lead) => $lead->isClosed());

        $pendingStages = [Pipeline::NEW_RFQ, Pipeline::UNDER_REVIEW, Pipeline::NEGOTIATION, Pipeline::PENDING_APPROVAL];
        $pending = $open->whereIn('stage', $pendingStages);

        $monthStart = Carbon::now($tz)->startOfMonth()->utc();
        $quotesThisMonth = Quote::visibleTo($user)->whereNotNull('sent_at')->where('sent_at', '>=', $monthStart)->count();

        // Conversion: Order Won ÷ all qualified (non-junk) leads created this financial year.
        $fyStartYear = 2000 + (int) substr(India::fyCode(), 0, 2);
        $fyStart = Carbon::create($fyStartYear, 4, 1, 0, 0, 0, $tz)->utc();
        $fyLeads = $all->where('created_at', '>=', $fyStart)->where('stage', '!=', Pipeline::JUNK);
        $conversion = $fyLeads->count() ? round($fyLeads->where('stage', Pipeline::WON)->count() / $fyLeads->count() * 100, 1) : 0;

        // Average first response (SLA time, so nights / Sundays don't count in business mode).
        $responded = $all->whereNotNull('first_response_at')->where('first_response_at', '>=', now()->subDays(90))->where('stage', '!=', Pipeline::JUNK);
        $avgResponse = $responded->count() ? (int) round($responded->avg(fn (Lead $l) => Sla::workingMinutes($l->created_at, $l->first_response_at))) : null;

        $buckets = collect(Pipeline::STAGES)->map(function ($meta, $stage) use ($all) {
            $leads = $all->where('stage', $stage);

            return [
                'stage' => $stage,
                'label' => $meta[0],
                'color' => $meta[1],
                'count' => $leads->count(),
                'value' => $leads->sum(fn ($l) => (float) $l->estimated_value),
                'breached' => $leads->filter(fn (Lead $l) => $l->sla()->isBreached())->count(),
            ];
        })->values();

        $today = Priority::sort($open)->filter(fn (Lead $l) => $l->priority_tier <= 5)->take(12);

        return view('admin.crm.dashboard', [
            'kpi' => [
                'active' => $open->count(),
                'pending' => $pending->count(),
                'pendingBreached' => $pending->filter(fn (Lead $l) => $l->sla()->isBreached())->count(),
                'pipelineValue' => $open->sum(fn ($l) => (float) $l->estimated_value),
                'quotesThisMonth' => $quotesThisMonth,
                'conversion' => $conversion,
                'avgResponse' => $avgResponse,
            ],
            'buckets' => $buckets,
            'actionList' => $today,
            'unmatched' => LeadEmail::unmatched()->count(),
            'failures' => $all->whereNotNull('email_failed_at')->count(),
            'incomplete' => $open->where('is_incomplete', true)->count(),
            'duplicates' => $open->where('possible_duplicate', true)->count(),
        ]);
    }
}
