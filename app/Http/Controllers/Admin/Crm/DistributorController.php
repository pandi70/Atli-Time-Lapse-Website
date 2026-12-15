<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Distributor;
use App\Models\DistributorState;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Quote;
use App\Models\State;
use App\Support\Crm\Geo;
use App\Support\Crm\India;
use App\Support\Crm\Pipeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Distributor master & state assignment matrix (FR-2P-1.1 / 1.2). Built in Phase 1 so the
 * routing engine is ready; leads route to Central Admin while no mapping is active.
 */
class DistributorController extends Controller
{
    public function index(): View
    {
        return view('admin.crm.distributors.index', [
            'distributors' => Distributor::with(['states', 'billingState'])
                ->withCount(['users'])
                ->orderBy('company_name')
                ->get()
                ->each(fn ($d) => $d->setAttribute('open_leads', Lead::where('distributor_id', $d->id)->open()->count())),
            'unmapped' => State::whereNotIn('id', DistributorState::where('is_active', true)->pluck('state_id'))->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Distributor(['status' => 'active', 'billing_mode' => 'direct']));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $distributor = Distributor::create($data['distributor']);
            $this->syncStates($distributor, $data['state_ids']);
        });

        return redirect()->route('admin.crm.distributors.index')->with('status', 'Distributor created.');
    }

    public function edit(Distributor $distributor): View
    {
        return $this->form($distributor);
    }

    public function update(Request $request, Distributor $distributor): RedirectResponse
    {
        $data = $this->validated($request, $distributor);
        $suspending = $distributor->isActive() && $data['distributor']['status'] !== 'active';

        DB::transaction(function () use ($distributor, $data, $suspending, $request) {
            // EC-14: deactivation bulk-reassigns open leads; closed deals keep their attribution.
            if ($suspending) {
                $target = $request->input('reassign_to') === 'central' ? null : (int) $request->input('reassign_to');
                if ($target && ! Distributor::whereKey($target)->where('status', 'active')->whereKeyNot($distributor->id)->exists()) {
                    throw ValidationException::withMessages(['reassign_to' => 'Choose Central Admin or another active distributor.']);
                }
                $open = Lead::where('distributor_id', $distributor->id)->open()->get();
                foreach ($open as $lead) {
                    $lead->update(['distributor_id' => $target]);
                    Quote::where('lead_id', $lead->id)->whereIn('status', ['draft', 'sent'])->update(['distributor_id' => $target]);
                    LeadActivity::create([
                        'lead_id' => $lead->id, 'type' => 'system', 'outcome' => 'Reassigned: distributor deactivated',
                        'body' => $distributor->company_name.' → '.($target ? Distributor::find($target)->company_name : 'Central Admin'),
                    ]);
                }
                AuditLog::record('distributor.deactivated', $distributor, [], ['reassigned_leads' => $open->count(), 'to' => $target ?? 'central']);
                $data['state_ids'] = [];
            }

            $distributor->update($data['distributor']);
            $this->syncStates($distributor, $data['state_ids']);
        });

        return redirect()->route('admin.crm.distributors.index')->with('status', 'Distributor updated.');
    }

    public function destroy(Distributor $distributor): RedirectResponse
    {
        if (Lead::where('distributor_id', $distributor->id)->exists()) {
            return back()->with('error', 'This distributor has leads. Suspend it instead so history keeps its attribution.');
        }
        $distributor->delete();

        return redirect()->route('admin.crm.distributors.index')->with('status', 'Distributor deleted.');
    }

    private function form(Distributor $distributor): View
    {
        $taken = DistributorState::with('distributor')
            ->where('is_active', true)
            ->when($distributor->exists, fn ($q) => $q->where('distributor_id', '!=', $distributor->id))
            ->get()
            ->mapWithKeys(fn ($m) => [$m->state_id => $m->distributor->company_name]);

        return view('admin.crm.distributors.form', [
            'distributor' => $distributor,
            'states' => State::options(),
            'selected' => $distributor->exists ? $distributor->states()->pluck('states.id')->all() : [],
            'taken' => $taken,
            'others' => Distributor::where('status', 'active')->whereKeyNot($distributor->id)->orderBy('company_name')->get(['id', 'company_name']),
            'openLeads' => $distributor->exists ? Lead::where('distributor_id', $distributor->id)->open()->count() : 0,
        ]);
    }

    /** @return array{distributor: array, state_ids: array<int, int>} */
    private function validated(Request $request, ?Distributor $distributor = null): array
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'min:2', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'billing_state_id' => ['required', 'integer', 'exists:states,id'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email:rfc,strict', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(array_keys(Distributor::STATUSES))],
            'billing_mode' => ['required', Rule::in(array_keys(Distributor::BILLING_MODES))],
            'bank_details' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'state_ids' => ['nullable', 'array'],
            'state_ids.*' => ['integer', 'exists:states,id'],
        ]);

        $gstin = India::normalizeGstin($data['gstin'] ?? null);
        if ($error = Geo::gstinMismatch($gstin, State::find($data['billing_state_id']))) {
            throw ValidationException::withMessages(['gstin' => $error]);
        }
        if ($gstin && Distributor::where('gstin', $gstin)->whereKeyNot($distributor?->id)->exists()) {
            throw ValidationException::withMessages(['gstin' => 'Another distributor already has this GSTIN.']);
        }
        if (filled($data['phone'] ?? null) && ! India::normalizeMobile($data['phone'])) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid 10-digit Indian mobile number.']);
        }

        $stateIds = array_map('intval', $data['state_ids'] ?? []);
        $conflicts = DistributorState::with('distributor', 'state')->whereIn('state_id', $stateIds)->where('is_active', true)
            ->when($distributor, fn ($q) => $q->where('distributor_id', '!=', $distributor->id))->get();
        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages(['state_ids' => 'Each state can have only one active distributor: '
                .$conflicts->map(fn ($c) => $c->state->name.' → '.$c->distributor->company_name)->implode(', ').'.']);
        }

        // Co-branding logo for quotes / ERP documents (Phase 2 letterhead option).
        unset($data['logo'], $data['remove_logo']);
        if ($request->hasFile('logo')) {
            if ($distributor?->logo_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($distributor->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('branding/distributors', 'public');
        } elseif ($request->boolean('remove_logo') && $distributor?->logo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($distributor->logo_path);
            $data['logo_path'] = null;
        }

        unset($data['state_ids']);
        $data['gstin'] = $gstin;
        $data['phone'] = filled($data['phone'] ?? null) ? India::normalizeMobile($data['phone']) : null;

        return ['distributor' => $data, 'state_ids' => $data['status'] === 'active' ? $stateIds : []];
    }

    private function syncStates(Distributor $distributor, array $stateIds): void
    {
        $before = $distributor->states()->pluck('states.id')->all();
        DistributorState::where('distributor_id', $distributor->id)->whereNotIn('state_id', $stateIds)->get()
            ->each(fn ($m) => $m->update(['is_active' => false]));
        foreach ($stateIds as $stateId) {
            DistributorState::updateOrCreate(['distributor_id' => $distributor->id, 'state_id' => $stateId], ['is_active' => true]);
        }
        if ($before != $stateIds) {
            AuditLog::record('distributor.states_changed', $distributor, ['state_ids' => $before], ['state_ids' => $stateIds]);
        }
    }
}
