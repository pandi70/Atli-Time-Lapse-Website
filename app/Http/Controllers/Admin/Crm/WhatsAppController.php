<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\WhatsappMessage;
use App\Services\Crm\WhatsAppService;
use App\Support\Crm\India;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** SRS §5.7 optional WhatsApp Business API: inbox, lead-page sending, linking unmatched replies. */
class WhatsAppController extends Controller
{
    use AuthorizesCrmRecords;

    public function __construct(private WhatsAppService $whatsapp) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('admin.crm.whatsapp.index', [
            'enabled' => $this->whatsapp->enabled(),
            'config' => [
                'phone_number_id' => filled(config('whatsapp.phone_number_id')),
                'access_token' => filled(config('whatsapp.access_token')),
                'app_secret' => filled(config('whatsapp.app_secret')),
                'verify_token' => filled(config('whatsapp.verify_token')),
            ],
            'webhookUrl' => route('api.v1.whatsapp.webhook'),
            'templates' => config('whatsapp.templates'),
            'unmatched' => $user->can('emails.unmatched') ? WhatsappMessage::unmatched()->latest()->limit(100)->get() : collect(),
            'messages' => WhatsappMessage::visibleTo($user)->whereNotNull('lead_id')->with('lead', 'user')->latest()->paginate(30),
        ]);
    }

    /** From the lead page: free text inside the 24-hour window, or an approved template. */
    public function send(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeRecord($lead);
        $data = $request->validate([
            'mode' => ['required', Rule::in(['text', 'quote_pdf', 'po_reminder', 'rfq_ack'])],
            'text' => ['required_if:mode,text', 'nullable', 'string', 'max:4000'],
        ]);

        $user = $request->user();
        if ($data['mode'] === 'text') {
            $this->whatsapp->sendText($lead, $data['text'], $user);

            return back()->with('status', 'WhatsApp message queued.');
        }

        $quote = $lead->activeQuote;
        $message = match ($data['mode']) {
            'rfq_ack' => $this->whatsapp->sendTemplate($lead, 'rfq_ack', [$lead->contact_name, $lead->reference, \App\Models\CompanySetting::current()->company_name ?? config('app.name')], null, $lead, $user),
            'quote_pdf' => $quote && $quote->pdf_path
                ? $this->whatsapp->sendTemplate($lead, 'quote_pdf', [$lead->contact_name, $quote->label(), India::money($quote->grand_total)],
                    ['disk' => config('crm.disk'), 'path' => $quote->pdf_path, 'name' => $quote->fileName()], $quote, $user)
                : throw ValidationException::withMessages(['whatsapp' => 'There is no sent quote to share.']),
            'po_reminder' => $quote
                ? $this->whatsapp->sendTemplate($lead, 'po_reminder', [$lead->contact_name, $quote->label(), $lead->reference], null, $quote, $user)
                : throw ValidationException::withMessages(['whatsapp' => 'There is no active quote to remind about.']),
        };

        if (! $message) {
            throw ValidationException::withMessages(['whatsapp' => 'WhatsApp is not configured, or this lead has no valid Indian mobile number.']);
        }

        return back()->with('status', 'WhatsApp '.config("whatsapp.templates.{$data['mode']}.label").' queued.');
    }

    public function link(Request $request, WhatsappMessage $message): RedirectResponse
    {
        abort_unless($message->isInbound() && ! $message->lead_id, 404);
        $data = $request->validate(['reference' => ['required', 'string', 'max:40']]);
        $lead = Lead::where('reference', trim($data['reference']))->first();
        if (! $lead) {
            throw ValidationException::withMessages(['reference' => 'No lead with reference '.$data['reference'].'.']);
        }
        $this->authorizeRecord($lead);
        $this->whatsapp->attach($message, $lead, $request->user());

        return back()->with('status', 'Message linked to '.$lead->reference.'.');
    }

    public function dismiss(WhatsappMessage $message): RedirectResponse
    {
        abort_unless($message->isInbound() && ! $message->lead_id, 404);
        \App\Models\AuditLog::record('whatsapp.dismissed', $message, [], ['from' => $message->wa_id]);
        $message->delete();

        return back()->with('status', 'Message dismissed.');
    }
}
