<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\CrmSetting;
use App\Models\Holiday;
use App\Models\Pincode;
use App\Models\State;
use App\Support\Crm\India;
use App\Support\Crm\PincodeImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * FR-5.1 SLA configuration plus seller identity, standard T&Cs and email routing.
 */
class CrmSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.crm.settings', [
            'crmSettings' => CrmSetting::current(),
            'states' => State::options(),
            'holidays' => Holiday::orderBy('date')->where('date', '>=', now()->subYear())->get(),
            'pincodeCount' => Pincode::count(),
            'apiConfigured' => filled(config('crm.api.key')) && filled(config('crm.api.secret')),
            'imapConfigured' => filled(config('crm.imap.host')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quote_sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'sla_mode' => ['required', Rule::in(['business', 'calendar'])],
            'work_days' => ['required_if:sla_mode,business', 'array'],
            'work_days.*' => ['integer', 'between:1,7'],
            'work_start' => ['required', 'date_format:H:i'],
            'work_end' => ['required', 'date_format:H:i', 'after:work_start'],
            'warning_pct' => ['required', 'integer', 'min:1', 'max:99'],
            'breach_pct' => ['required', 'integer', 'min:50', 'max:300', 'gt:warning_pct'],
            'follow_up_sla_hours' => ['required', 'integer', 'min:1', 'max:2160'],
            'revision_sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'approval_sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'breach_digest_enabled' => ['nullable', 'boolean'],
            'seller_state_id' => ['required', 'integer', 'exists:states,id'],
            'seller_legal_name' => ['required', 'string', 'max:150'],
            'seller_gstin' => ['nullable', 'string', 'max:20'],
            'seller_address' => ['nullable', 'string', 'max:1000'],
            'bank_details' => ['nullable', 'string', 'max:1000'],
            'signatory_name' => ['nullable', 'string', 'max:120'],
            'signatory_designation' => ['nullable', 'string', 'max:120'],
            'standard_terms' => ['required', 'string', 'max:20000'],
            'quote_validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'internal_alert_emails' => ['nullable', 'string', 'max:500'],
            'quotes_email' => ['nullable', 'email:rfc,strict', 'max:150'],
            'central_bcc_email' => ['nullable', 'email:rfc,strict', 'max:150'],
        ]);

        foreach (array_filter(array_map('trim', explode(',', (string) ($data['internal_alert_emails'] ?? '')))) as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['internal_alert_emails' => "Invalid email address: {$email}"]);
            }
        }
        $gstin = India::normalizeGstin($data['seller_gstin'] ?? null);
        $state = State::find($data['seller_state_id']);
        if ($gstin && (! India::isValidGstin($gstin) || substr($gstin, 0, 2) !== $state->gst_code)) {
            throw ValidationException::withMessages(['seller_gstin' => "Enter a valid GSTIN that starts with {$state->gst_code} ({$state->name})."]);
        }

        $data['seller_gstin'] = $gstin;
        $data['breach_digest_enabled'] = $request->boolean('breach_digest_enabled');
        $data['work_days'] = array_map('intval', $data['work_days'] ?? [1, 2, 3, 4, 5, 6]);

        CrmSetting::current()->update($data);

        return back()->with('status', 'CRM settings saved.');
    }

    public function addHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:120'],
        ], ['date.unique' => 'That date is already a holiday.']);
        Holiday::create($data);

        return back()->with('status', 'Holiday added.');
    }

    public function removeHoliday(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('status', 'Holiday removed.');
    }

    /** Global company brochures, attached to every quote (FR-4.3). PDF only, 5 MB max. */
    public function addBrochure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf', 'mimetypes:application/pdf'],
        ], ['file.mimes' => 'Brochures must be PDF files.', 'file.mimetypes' => 'The file is not a real PDF.', 'file.max' => 'Brochures can be at most 5 MB.']);

        $path = $request->file('file')->storeAs('crm/brochures', Str::slug($data['name']).'-'.Str::random(6).'.pdf', config('crm.disk'));
        $settings = CrmSetting::current();
        $settings->update(['global_brochures' => array_merge($settings->global_brochures ?? [], [['name' => $data['name'], 'path' => $path]])]);

        return back()->with('status', 'Brochure added.');
    }

    public function removeBrochure(int $index): RedirectResponse
    {
        $settings = CrmSetting::current();
        $brochures = $settings->global_brochures ?? [];
        if (isset($brochures[$index])) {
            Storage::disk(config('crm.disk'))->delete($brochures[$index]['path']);
            array_splice($brochures, $index, 1);
            $settings->update(['global_brochures' => $brochures]);
        }

        return back()->with('status', 'Brochure removed.');
    }

    public function importPincodes(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:51200', 'mimes:csv,txt']]);

        try {
            $result = PincodeImporter::import($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', number_format($result['imported']).' pincode rows imported, '.number_format($result['skipped']).' skipped.');
    }
}
