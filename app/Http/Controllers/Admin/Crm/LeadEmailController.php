<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadEmail;
use App\Services\Crm\CrmMailer;
use App\Services\Crm\InboundMailProcessor;
use App\Services\Crm\LeadStageService;
use App\Support\Crm\Pipeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LeadEmailController extends Controller
{
    use AuthorizesCrmRecords;

    /** Follow-up / clarification email from inside the CRM (FR-7.1: no direct mailboxes). */
    public function store(Request $request, Lead $lead, CrmMailer $mailer, LeadStageService $stages): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $data = $request->validate([
            'to' => ['required', 'email:rfc,strict', 'max:150'],
            'cc' => ['nullable', 'string', 'max:500'],
            'subject' => ['required', 'string', 'max:250'],
            'message' => ['required', 'string', 'max:10000'],
            'awaiting_info' => ['nullable', 'boolean'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png'],
        ], ['files.*.mimes' => 'Attachments must be PDF, JPG or PNG files.']);

        $files = [];
        foreach ($request->file('files', []) as $file) {
            $name = Str::limit(preg_replace('/[^A-Za-z0-9 _.\-]+/', '_', $file->getClientOriginalName()), 150, '');
            $files[] = [
                'disk' => config('crm.disk'),
                'path' => $file->storeAs('crm/outbound/'.$lead->reference, Str::random(8).'-'.$name, config('crm.disk')),
                'name' => $name,
            ];
        }

        $inReplyTo = $lead->emails()->where('direction', 'in')->first();
        $mailer->send(
            $lead, 'message', [$data['to']], $data['subject'], nl2br(e($data['message'])),
            array_filter(array_map('trim', explode(',', (string) ($data['cc'] ?? '')))), [], $files, null, $inReplyTo,
        );
        $lead->forceFill(['unread_reply_at' => null, 'first_response_at' => $lead->first_response_at])->save();

        if ($request->boolean('awaiting_info') && in_array($lead->stage, [Pipeline::NEW_RFQ, Pipeline::UNDER_REVIEW], true)) {
            if ($lead->stage === Pipeline::NEW_RFQ) {
                $stages->transition($lead, Pipeline::UNDER_REVIEW, ['remarks' => 'Clarification requested by email'], $request->user());
            }
            LeadActivity::create(['lead_id' => $lead->id, 'type' => 'info_requested', 'outcome' => 'Awaiting customer info (SLA paused)']);
            $stages->pauseSla($lead->refresh());
        }

        return back()->with('status', 'Email queued to '.$data['to'].'.');
    }

    public function show(LeadEmail $email): View
    {
        if ($email->lead) {
            $this->authorizeRecord($email->lead);
        } else {
            abort_unless(auth()->user()->can('emails.unmatched'), 403);
        }
        if ($email->direction === 'in' && ! $email->is_read) {
            $email->forceFill(['is_read' => true])->save();
        }

        return view('admin.crm.emails.show', ['email' => $email->load('lead', 'quote', 'user')]);
    }

    public function attachment(LeadEmail $email, int $index): Response
    {
        if ($email->lead) {
            $this->authorizeRecord($email->lead);
        } else {
            abort_unless(auth()->user()->can('emails.unmatched'), 403);
        }
        $file = $email->attachments[$index] ?? abort(404);
        $disk = Storage::disk($file['disk'] ?? config('crm.disk'));
        abort_unless($disk->exists($file['path']), 404);

        return $disk->download($file['path'], $file['name']);
    }

    /** FR-7.3 Unmatched inbox queue. */
    public function unmatched(Request $request): View
    {
        $emails = LeadEmail::unmatched()->latest('id')->paginate(20);

        return view('admin.crm.emails.unmatched', [
            'emails' => $emails,
            // Suggest leads whose contact email or subject token matches.
            'suggestions' => $emails->getCollection()->mapWithKeys(function (LeadEmail $email) {
                preg_match('/RFQ-\d{4}-\d{4,}/i', (string) $email->subject, $m);

                return [$email->id => Lead::query()
                    ->where(fn ($q) => $q->where('email', $email->from_email)->when($m, fn ($q) => $q->orWhere('reference', strtoupper($m[0]))))
                    ->latest('id')->limit(3)->get(['id', 'reference', 'company_name', 'contact_name'])];
            }),
        ]);
    }

    public function link(Request $request, LeadEmail $email, InboundMailProcessor $processor): RedirectResponse
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:20']]);
        $lead = Lead::where('reference', strtoupper(trim($data['reference'])))->first();
        if (! $lead) {
            return back()->with('error', 'No lead with reference '.$data['reference'].'.');
        }
        $this->authorizeRecord($lead);

        $processor->attachToLead($email, $lead, 'manual');
        AuditLog::record('email.linked', $email, [], ['lead' => $lead->reference]);

        return back()->with('status', 'Email linked to '.$lead->reference.'.');
    }

    /** Start a new lead pre-filled from an unmatched email. */
    public function spawnLead(LeadEmail $email): RedirectResponse
    {
        return redirect()->route('admin.crm.leads.create', [
            'from_email' => $email->id,
        ]);
    }

    public function dismiss(LeadEmail $email): RedirectResponse
    {
        $email->forceFill(['status' => 'dismissed'])->save();
        AuditLog::record('email.dismissed', $email);

        return back()->with('status', 'Email removed from the queue.');
    }
}
