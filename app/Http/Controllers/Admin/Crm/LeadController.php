<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Distributor;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadEmail;
use App\Services\Crm\InboundMailProcessor;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use App\Services\Crm\LeadIntake;
use App\Services\Crm\LeadStageService;
use App\Services\Crm\QuoteAttachments;
use App\Support\Crm\Geo;
use App\Support\Crm\India;
use App\Support\Crm\LeadRules;
use App\Support\Crm\Pipeline;
use App\Support\Crm\Priority;
use App\Support\Crm\Rbac;
use App\Support\Crm\Territory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeadController extends Controller
{
    use AuthorizesCrmRecords;

    /**
     * Priority-sorted lead list (SRS §3.2) with global search & filters (FR-8.3).
     */
    public function index(Request $request): View
    {
        $f = [
            'q' => $request->string('q')->trim()->toString(),
            'stage' => array_key_exists($request->query('stage'), Pipeline::STAGES) ? $request->query('stage') : '',
            'view' => in_array($request->query('view'), ['open', 'closed', 'all'], true) ? $request->query('view') : 'open',
            'state_id' => $request->integer('state_id') ?: null,
            'product' => $request->string('product')->toString(),
            'source' => array_key_exists($request->query('source'), Pipeline::SOURCES) ? $request->query('source') : '',
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
            'sla' => in_array($request->query('sla'), ['breached', 'warning', 'ok', 'paused'], true) ? $request->query('sla') : '',
            'flag' => in_array($request->query('flag'), ['non_standard', 'incomplete', 'duplicate', 'unread', 'email_failed'], true) ? $request->query('flag') : '',
        ];

        $leads = $this->filteredQuery($f)->with(['state', 'items', 'account', 'activeQuote', 'distributor', 'assignedUser'])->get();

        if ($f['sla']) {
            $leads = $leads->filter(fn (Lead $lead) => $lead->sla()->status === $f['sla']);
        }

        $sorted = Priority::sort($leads);
        $perPage = 25;
        $page = max(1, $request->integer('page', 1));
        $paginator = new LengthAwarePaginator(
            $sorted->forPage($page, $perPage)->values(), $sorted->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('admin.crm.leads.index', [
            'leads' => $paginator,
            'filters' => $f,
            'states' => State::options(),
            'products' => Product::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'sku']),
            'pipelineValue' => $sorted->sum(fn ($lead) => (float) $lead->estimated_value),
            'breached' => $sorted->filter(fn ($lead) => $lead->sla()->isBreached())->count(),
        ]);
    }

    private function filteredQuery(array $f)
    {
        $user = auth()->user();

        return Lead::query()
            ->visibleTo($user)
            // Finance/Ops see Won/PO onwards only (SRS §2.2).
            ->when($user->hasRole(Rbac::FINANCE_OPS) && ! $user->hasRole(Rbac::CENTRAL_ADMIN), fn ($q) => $q->where('stage', Pipeline::WON))
            ->when($f['stage'], fn ($q) => $q->where('stage', $f['stage']))
            ->when(! $f['stage'] && $f['view'] === 'open', fn ($q) => $q->whereNotIn('stage', Pipeline::CLOSED))
            ->when(! $f['stage'] && $f['view'] === 'closed', fn ($q) => $q->whereIn('stage', Pipeline::CLOSED))
            ->when($f['q'], function ($q) use ($f) {
                $term = $f['q'];
                $digits = preg_replace('/\D+/', '', $term);
                $mobile = India::normalizeMobile($term) ?? (strlen($digits) >= 5 ? $digits : null);
                $q->where(fn ($q) => $q
                    ->where('reference', 'like', "%{$term}%")
                    ->orWhere('contact_name', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('gstin', 'like', '%'.strtoupper($term).'%')
                    ->orWhere('pincode', $term)
                    ->when($mobile, fn ($q) => $q->orWhere('mobile', 'like', "%{$mobile}%"))
                    ->orWhereHas('account', fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('gstin', 'like', '%'.strtoupper($term).'%'))
                    ->orWhereHas('quotes', fn ($q) => $q->where('quote_number', 'like', "%{$term}%")));
            })
            ->when($f['state_id'], fn ($q) => $q->where('state_id', $f['state_id']))
            ->when($f['product'], fn ($q) => $q->whereHas('items', fn ($q) => $q->where('sku_code', $f['product'])))
            ->when($f['source'], fn ($q) => $q->where('lead_source', $f['source']))
            ->when($f['from'], fn ($q) => $q->where('created_at', '>=', Carbon::parse($f['from'], config('crm.display_timezone'))->startOfDay()->utc()))
            ->when($f['to'], fn ($q) => $q->where('created_at', '<=', Carbon::parse($f['to'], config('crm.display_timezone'))->endOfDay()->utc()))
            ->when($f['flag'] === 'non_standard', fn ($q) => $q->whereHas('quotes', fn ($q) => $q->where('is_active', true)
                ->where(fn ($q) => $q->where('is_non_standard_terms', true)->orWhere('is_below_floor_price', true)->orWhere('has_zero_price', true))))
            ->when($f['flag'] === 'incomplete', fn ($q) => $q->where('is_incomplete', true))
            ->when($f['flag'] === 'duplicate', fn ($q) => $q->where('possible_duplicate', true))
            ->when($f['flag'] === 'unread', fn ($q) => $q->whereNotNull('unread_reply_at'))
            ->when($f['flag'] === 'email_failed', fn ($q) => $q->whereNotNull('email_failed_at'));
    }

    public function create(Request $request): View
    {
        $fromEmail = $request->integer('from_email')
            ? LeadEmail::unmatched()->find($request->integer('from_email'))
            : null;

        return view('admin.crm.leads.create', [
            'states' => $this->stateOptions($request->user()),
            'products' => Product::where('is_active', true)->orderBy('sort_order')->get(),
            'fromEmail' => $fromEmail,
        ]);
    }

    /**
     * New Lead form: existing customers whose contact name, company, mobile or email match what the
     * user is typing. Choosing one fills the form with the saved details, so the intake links the new
     * lead to that customer instead of creating a duplicate. Same visibility as the Customers page.
     */
    public function customerLookup(Request $request): JsonResponse
    {
        $term = trim(mb_substr($request->string('q')->toString(), 0, 80));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $user = $request->user();
        $like = '%'.addcslashes($term, '%_\\').'%';
        $digits = preg_replace('/\D/', '', $term);

        $contacts = Contact::query()
            ->with('account.state')
            ->where('is_active', true)
            ->whereHas('account', fn ($q) => $q->whereNull('merged_into_id')
                ->when(! $user->hasRole(Rbac::CENTRAL_ADMIN), fn ($q) => $q->whereHas('leads', fn ($q) => $q->visibleTo($user))))
            ->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->when(strlen($digits) >= 4, fn ($q) => $q->orWhere('mobile', 'like', '%'.$digits.'%'))
                ->orWhereHas('account', fn ($q) => $q->where('name', 'like', $like)))
            ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [addcslashes($term, '%_\\').'%'])
            ->orderBy('name')
            ->limit(8)
            ->get();

        return response()->json(['results' => $contacts->map(fn (Contact $c) => [
            'name' => $c->name,
            'designation' => $c->designation,
            'mobile' => $c->mobile,
            'email' => $c->email,
            'company' => $c->account->name,
            'gstin' => $c->account->gstin,
            'state_id' => $c->account->state_id,
            'state' => $c->account->state?->name,
            'city' => $c->account->city,
            'pincode' => $c->account->pincode,
            'status' => \App\Models\Account::STATUSES[$c->account->status] ?? $c->account->status,
        ])->values()]);
    }

    /** FR-1.4 manual lead creation, same validation as the website. */
    public function store(Request $request, LeadIntake $intake): RedirectResponse
    {
        $allowOverride = $request->boolean('state_override') && $request->user()->hasRole(Rbac::CENTRAL_ADMIN);
        $data = LeadRules::validate($request->all(), 'manual', $allowOverride);
        $this->ensureTerritory($request->user(), $data['location']['state_id'] ?? null, 'location.state_id');
        $data['assigned_user_id'] = $request->user()->hasRole(Rbac::CENTRAL_ADMIN) ? null : $request->user()->id;

        ['lead' => $lead, 'duplicate' => $duplicate] = $intake->ingest($data, sendEmails: $request->boolean('send_acknowledgement', true));

        if ($allowOverride) {
            AuditLog::record('lead.pincode_state_override', $lead, [], ['pincode' => $lead->pincode, 'state_id' => $lead->state_id]);
        }

        // Spawned from the Unmatched queue: attach the original email to the new lead.
        if ($request->integer('from_email') && ($email = LeadEmail::unmatched()->find($request->integer('from_email')))) {
            app(InboundMailProcessor::class)->attachToLead($email, $lead, 'manual');
        }

        return redirect()->route('admin.crm.leads.show', $lead)->with('status', $duplicate
            ? "This enquiry was already received a few minutes ago as {$lead->reference}."
            : "Lead {$lead->reference} created.");
    }

    public function show(Lead $lead, QuoteAttachments $attachments): View
    {
        $this->authorizeRecord($lead);
        $lead->load([
            'state', 'items.product', 'account.contacts', 'contact', 'distributor', 'assignedUser', 'creator',
            'quotes.items', 'quotes.sender', 'purchaseOrders.quote', 'activities.user',
            'emails' => fn ($q) => $q->whereNotIn('kind', ['internal_alert', 'distributor_alert']),
        ]);
        $user = auth()->user();

        return view('admin.crm.leads.show', [
            'lead' => $lead,
            'sla' => $lead->sla(),
            'tier' => Priority::tier($lead),
            'nextStages' => array_values(array_filter(
                Pipeline::nextStages($lead->stage, $user->can('leads.reopen')),
                fn ($stage) => ! isset(Pipeline::ACTION_ONLY[$stage]),
            )),
            'draft' => $lead->quotes->firstWhere('status', 'draft'),
            'activeQuote' => $lead->quotes->firstWhere('is_active', true),
            // Distributors reassign only within their own team (SRS §2.2).
            'users' => User::where('is_active', true)
                ->when(! $user->hasRole(Rbac::CENTRAL_ADMIN), fn ($q) => $q->where('distributor_id', $user->distributor_id ?? 0))
                ->orderBy('name')->get(['id', 'name']),
            'distributors' => Distributor::where('status', 'active')->orderBy('company_name')->get(['id', 'company_name']),
            'deliveryFailures' => $lead->emails()->whereIn('status', ['failed', 'bounced'])->latest('id')->get(),
            'missingPamphlets' => $lead->items->filter(fn ($item) => $item->product && $item->product->pamphlets()->doesntExist())->pluck('sku_code')->all(),
        ]);
    }

    public function edit(Lead $lead): View
    {
        $this->authorizeRecord($lead);

        return view('admin.crm.leads.edit', [
            'lead' => $lead->load('items'),
            'states' => $this->stateOptions(auth()->user()),
            'products' => Product::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    /** Complete or correct qualification (e.g. clear the Incomplete badge). */
    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        if ($lead->isClosed()) {
            return back()->with('error', 'Closed leads cannot be edited. Reopen the lead first.');
        }

        $data = $request->validate([
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'max:150', 'email:rfc,strict'],
            'designation' => ['nullable', 'string', 'max:100'],
            'company_name' => ['required', 'string', 'min:2', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pincode' => ['required', 'string', 'regex:'.India::PINCODE_REGEX],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'city' => ['required', 'string', 'max:120'],
            'project_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.needs_solar' => ['nullable', 'boolean'],
            'lock_version' => ['required', 'integer'],
        ], ['pincode.regex' => 'Enter a valid 6-digit Indian pincode.']);
        $this->ensureTerritory($request->user(), (int) $data['state_id'], 'state_id');

        $mobile = India::normalizeMobile($data['mobile']);
        $state = State::find($data['state_id']);
        $errors = array_filter([
            'mobile' => $mobile ? null : 'Please enter a valid 10-digit Indian mobile number.',
            'pincode' => ($request->boolean('state_override') && $request->user()->hasRole(Rbac::CENTRAL_ADMIN)) ? null : Geo::stateMismatch($data['pincode'], $state),
            'gstin' => Geo::gstinMismatch($data['gstin'] ?? null, $state),
        ]);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        if ((int) $data['lock_version'] !== (int) $lead->lock_version) {
            throw ValidationException::withMessages(['lead' => 'This lead was changed by someone else at '.India::ist($lead->updated_at).'. Reload and try again.']);
        }

        DB::transaction(function () use ($lead, $data, $mobile, $state) {
            $lead->items()->delete();
            $value = 0;
            foreach ($data['items'] as $item) {
                $product = Product::find($item['product_id']);
                $lead->items()->create([
                    'product_id' => $product->id,
                    'sku_code' => strtoupper($product->sku ?: $product->name),
                    'quantity' => $item['quantity'],
                    'needs_solar' => (bool) ($item['needs_solar'] ?? false),
                ]);
                $value += $item['quantity'] * $product->listPrice();
            }

            $distributor = $state->id !== $lead->territory_state_id ? Territory::distributorFor($state) : $lead->distributor;
            $lead->fill([
                'contact_name' => $data['contact_name'],
                'mobile' => $mobile,
                'email' => India::normalizeEmail($data['email']),
                'designation' => $data['designation'] ?? null,
                'company_name' => $data['company_name'],
                'gstin' => India::normalizeGstin($data['gstin'] ?? null),
                'pincode' => $data['pincode'],
                'state_id' => $state->id,
                'territory_state_id' => $state->id,
                'distributor_id' => $distributor?->id,
                'city' => $data['city'],
                'project_notes' => $data['project_notes'] ?? null,
                'is_incomplete' => false,
                'estimated_value' => $lead->activeQuote ? $lead->estimated_value : $value,
            ]);
            $lead->lock_version++;
            $lead->save();

            LeadActivity::create(['lead_id' => $lead->id, 'type' => 'system', 'outcome' => 'Lead details updated']);
        });

        return redirect()->route('admin.crm.leads.show', $lead)->with('status', 'Lead updated.');
    }

    public function stage(Request $request, Lead $lead, LeadStageService $stages): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(Pipeline::STAGES))],
            'remarks' => ['nullable', 'string', 'max:1000'],
            're_engagement_date' => ['nullable', 'date'],
            'po_follow_up_date' => ['nullable', 'date'],
            'loss_reason' => ['nullable', 'string'],
            'loss_remarks' => ['nullable', 'string', 'max:1000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $stages->transition($lead, $data['stage'], $data, $request->user());

        return back()->with('status', 'Stage changed to '.Pipeline::label($data['stage']).'.');
    }

    /** Manual reassignment (owner / distributor) with a logged reason. Bulk moves and owner alerts are Phase 2. */
    public function assign(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $data = $request->validate([
            'assigned_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'distributor_id' => ['nullable', 'integer', Rule::exists('distributors', 'id')->where('status', 'active')],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], ['distributor_id.exists' => 'Choose an active distributor.', 'assigned_user_id.exists' => 'Choose an active user.']);

        // SRS §2.2: Central Admin reassigns any → any; a distributor only among its own users, territory unchanged.
        $user = $request->user();
        if (! $user->hasRole(Rbac::CENTRAL_ADMIN)) {
            abort_unless($user->hasRole(Rbac::DISTRIBUTOR) && $user->distributor_id && $lead->distributor_id === $user->distributor_id, 403);
            $data['distributor_id'] = $user->distributor_id;
            if (! empty($data['assigned_user_id']) && ! User::whereKey($data['assigned_user_id'])->where('distributor_id', $user->distributor_id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['assigned_user_id' => 'Choose a user from your own distributor team.']);
            }
        }

        $old = $lead->only(['assigned_user_id', 'distributor_id']);
        $lead->forceFill([
            'assigned_user_id' => $data['assigned_user_id'] ?? null,
            'distributor_id' => $data['distributor_id'] ?? null,
        ])->save();
        $lead->quotes()->whereIn('status', ['draft', 'sent'])->update($lead->only(['assigned_user_id', 'distributor_id']));

        AuditLog::record('lead.reassigned', $lead, $old, $lead->only(['assigned_user_id', 'distributor_id']), $data['reason']);
        LeadActivity::create([
            'lead_id' => $lead->id, 'user_id' => $request->user()->id, 'type' => 'system',
            'outcome' => 'Lead reassigned', 'body' => $data['reason'],
        ]);

        return back()->with('status', 'Lead reassigned.');
    }

    public function followUp(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $data = $request->validate(['next_follow_up_at' => ['nullable', 'date']]);
        $at = filled($data['next_follow_up_at'] ?? null) ? Carbon::parse($data['next_follow_up_at'], config('crm.display_timezone'))->utc() : null;

        $lead->update(['next_follow_up_at' => $at]);

        return back()->with('status', $at ? 'Follow-up set for '.India::ist($at).'.' : 'Follow-up cleared.');
    }

    public function markRead(Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $lead->forceFill(['unread_reply_at' => null])->save();
        $lead->emails()->where('direction', 'in')->update(['is_read' => true]);

        return back()->with('status', 'Customer reply marked as handled.');
    }

    public function dismissAlert(Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        AuditLog::record('lead.delivery_alert_dismissed', $lead, [], [], $lead->email_failed_reason);
        $lead->forceFill(['email_failed_at' => null, 'email_failed_reason' => null])->save();

        return back()->with('status', 'Delivery alert dismissed.');
    }

    /** FR-7.4 manual activity logging (calls, WhatsApp, meetings, notes). */
    public function logActivity(Request $request, Lead $lead, LeadStageService $stages): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $data = $request->validate([
            'type' => ['required', Rule::in([...array_keys(LeadActivity::MANUAL_TYPES), 'info_requested'])],
            'outcome' => ['nullable', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:5000'],
            'occurred_at' => ['nullable', 'date'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $tz = config('crm.display_timezone');
        $followUp = filled($data['next_follow_up_at'] ?? null) ? Carbon::parse($data['next_follow_up_at'], $tz)->utc() : null;

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => $data['type'],
            'outcome' => $data['outcome'] ?? null,
            'body' => $data['body'] ?? null,
            'occurred_at' => filled($data['occurred_at'] ?? null) ? Carbon::parse($data['occurred_at'], $tz)->utc() : now(),
            'next_follow_up_at' => $followUp,
        ]);

        $lead->forceFill(array_filter([
            'last_activity_at' => now(),
            'next_follow_up_at' => $followUp,
        ]))->save();

        // "Awaiting customer info" pauses the quote-response clock while in review.
        if ($data['type'] === 'info_requested' && in_array($lead->stage, [Pipeline::UNDER_REVIEW, Pipeline::NEW_RFQ], true)) {
            if ($lead->stage === Pipeline::NEW_RFQ) {
                $stages->transition($lead, Pipeline::UNDER_REVIEW, ['remarks' => 'Awaiting customer info'], $request->user());
            }
            $stages->pauseSla($lead->refresh());
        }

        return back()->with('status', 'Activity logged.');
    }

    /** State ids a distributor may create/move leads into (SRS §2.2 "Assigned States Only"); null = all. */
    private function allowedStateIds(?User $user): ?array
    {
        if (! $user || $user->hasRole(Rbac::CENTRAL_ADMIN) || ! $user->hasRole(Rbac::DISTRIBUTOR)) {
            return null;
        }

        return $user->distributor?->states()->pluck('states.id')->map(fn ($id) => (int) $id)->all() ?? [];
    }

    private function stateOptions(?User $user)
    {
        $allowed = $this->allowedStateIds($user);

        return $allowed === null ? State::options() : State::options()->whereIn('id', $allowed)->values();
    }

    private function ensureTerritory(?User $user, ?int $stateId, string $field): void
    {
        $allowed = $this->allowedStateIds($user);
        if ($allowed !== null && ! in_array((int) $stateId, $allowed, true)) {
            throw ValidationException::withMessages([$field => 'You can only create or move leads into your assigned states.']);
        }
    }
}
