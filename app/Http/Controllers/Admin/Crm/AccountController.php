<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\State;
use App\Support\Crm\Geo;
use App\Support\Crm\India;
use App\Support\Crm\Rbac;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Customer Master (FR-3). Everyone with access can read; only Central Admin edits,
 * merges or deactivates, and every edit is audited field by field.
 */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = array_key_exists($request->query('status'), Account::STATUSES) ? $request->query('status') : '';
        $user = $request->user();

        $accounts = Account::query()
            ->with('state')
            ->withCount(['leads', 'contacts'])
            ->whereNull('merged_into_id')
            ->when(! $user->hasRole(Rbac::CENTRAL_ADMIN), fn ($q) => $q->whereHas('leads', fn ($q) => $q->visibleTo($user)))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('gstin', 'like', '%'.strtoupper($search).'%')
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('pincode', $search)
                ->orWhereHas('contacts', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', '%'.preg_replace('/\D/', '', $search).'%'))))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->boolean('duplicates'), fn ($q) => $q->where('possible_duplicate', true))
            ->orderByDesc('possible_duplicate')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.crm.accounts.index', compact('accounts', 'search', 'status'));
    }

    public function show(Request $request, Account $account): View
    {
        $user = $request->user();
        abort_unless($user->hasRole(Rbac::CENTRAL_ADMIN) || $account->leads()->visibleTo($user)->exists(), 403);

        return view('admin.crm.accounts.show', [
            'account' => $account->load('state', 'mergedInto'),
            'contacts' => $account->contacts()->get(),
            'leads' => $account->leads()->visibleTo($user)->with('activeQuote')->latest('id')->get(),
            'orders' => $account->purchaseOrders()->with('lead')->latest('id')->get(),
            'history' => AuditLog::with('user')->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('entity_type', 'Account')->where('entity_id', $account->id))
                ->orWhere(fn ($q) => $q->where('entity_type', 'Contact')->whereIn('entity_id', $account->contacts()->pluck('id'))))
                ->latest('id')->limit(50)->get(),
            'mergeTargets' => Account::whereKeyNot($account->id)->whereNull('merged_into_id')->orderBy('name')->get(['id', 'name', 'gstin']),
        ]);
    }

    public function create(): View
    {
        return view('admin.crm.accounts.form', ['account' => new Account(['status' => 'verified']), 'states' => State::options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $account = Account::create($this->validated($request));
        $account->contacts()->create($this->validatedContact($request, true) + ['is_primary' => true]);

        return redirect()->route('admin.crm.accounts.show', $account)->with('status', 'Customer created.');
    }

    public function edit(Account $account): View
    {
        return view('admin.crm.accounts.form', ['account' => $account, 'states' => State::options()]);
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $account->update($this->validated($request, $account));

        return redirect()->route('admin.crm.accounts.show', $account)->with('status', 'Customer updated. Sent quotes keep their original details.');
    }

    /** Merge this (duplicate) account into another: contacts, leads, quotes and POs move across. */
    public function merge(Request $request, Account $account): RedirectResponse
    {
        $data = $request->validate([
            'target_id' => ['required', 'integer', Rule::exists('accounts', 'id')->whereNull('merged_into_id'), Rule::notIn([$account->id])],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        $target = Account::findOrFail($data['target_id']);

        DB::transaction(function () use ($account, $target, $data) {
            $counts = [
                'contacts' => $account->contacts()->update(['account_id' => $target->id, 'is_primary' => false]),
                'leads' => Lead::where('account_id', $account->id)->update(['account_id' => $target->id]),
                'quotes' => $account->quotes()->update(['account_id' => $target->id]),
                'purchase_orders' => $account->purchaseOrders()->update(['account_id' => $target->id]),
            ];
            if (! $target->gstin && $account->gstin) {
                $gstin = $account->gstin;
                $account->update(['gstin' => null]);
                $target->update(['gstin' => $gstin]);
            }
            $account->update(['merged_into_id' => $target->id, 'status' => 'inactive', 'possible_duplicate' => false]);
            $target->update(['possible_duplicate' => false]);

            AuditLog::record('account.merged', $account, [], ['into' => $target->id, 'moved' => $counts], $data['reason']);
        });

        return redirect()->route('admin.crm.accounts.show', $target)->with('status', "{$account->name} merged into {$target->name}.");
    }

    public function storeContact(Request $request, Account $account): RedirectResponse
    {
        $data = $this->validatedContact($request);
        DB::transaction(function () use ($account, $data, $request) {
            if ($request->boolean('is_primary')) {
                $account->contacts()->update(['is_primary' => false]);
            }
            $account->contacts()->create($data + ['is_primary' => $request->boolean('is_primary') || ! $account->contacts()->exists()]);
        });

        return back()->with('status', 'Contact added.');
    }

    public function updateContact(Request $request, Contact $contact): RedirectResponse
    {
        $data = $this->validatedContact($request, false, $contact);
        DB::transaction(function () use ($contact, $data, $request) {
            if ($request->boolean('is_primary')) {
                Contact::where('account_id', $contact->account_id)->whereKeyNot($contact->id)->update(['is_primary' => false]);
            }
            $contact->update($data + ['is_primary' => $request->boolean('is_primary'), 'is_active' => $request->boolean('is_active', true)]);
        });

        return back()->with('status', 'Contact updated.');
    }

    private function validated(Request $request, ?Account $account = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'city' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'regex:'.India::PINCODE_REGEX],
            'industry' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Account::STATUSES))],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'shipping_state_id' => ['nullable', 'integer', 'exists:states,id'],
        ], ['pincode.regex' => 'Enter a valid 6-digit Indian pincode.']);

        $state = State::find($data['state_id']);
        $gstin = India::normalizeGstin($data['gstin'] ?? null);
        $errors = array_filter([
            'gstin' => Geo::gstinMismatch($gstin, $state)
                ?? ($gstin && Account::where('gstin', $gstin)->whereKeyNot($account?->id)->exists() ? 'Another customer already has this GSTIN. Merge the two records instead.' : null),
            'pincode' => filled($data['pincode'] ?? null) && ! $request->boolean('state_override') ? Geo::stateMismatch($data['pincode'], $state) : null,
        ]);
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $data['gstin'] = $gstin;
        if ($request->has('possible_duplicate')) {
            $data['possible_duplicate'] = $request->boolean('possible_duplicate');
        }

        return $data;
    }

    private function validatedContact(Request $request, bool $prefixed = false, ?Contact $contact = null): array
    {
        $p = $prefixed ? 'contact_' : '';
        $data = $request->validate([
            $p.'name' => ['required', 'string', 'min:2', 'max:120'],
            $p.'mobile' => ['nullable', 'string', 'max:20'],
            $p.'email' => ['nullable', 'email:rfc,strict', 'max:150'],
            $p.'designation' => ['nullable', 'string', 'max:100'],
        ]);
        $mobile = $data[$p.'mobile'] ?? null;
        if (filled($mobile) && ! India::normalizeMobile($mobile)) {
            throw ValidationException::withMessages([$p.'mobile' => 'Please enter a valid 10-digit Indian mobile number.']);
        }
        if (blank($mobile) && blank($data[$p.'email'] ?? null)) {
            throw ValidationException::withMessages([$p.'mobile' => 'Add a mobile number or an email address for the contact.']);
        }

        return [
            'name' => $data[$p.'name'],
            'mobile' => $mobile,
            'email' => $data[$p.'email'] ?? null,
            'designation' => $data[$p.'designation'] ?? null,
        ];
    }
}
