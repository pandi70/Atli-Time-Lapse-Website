<?php

namespace App\Http\Controllers;

use App\Mail\ContactFormSubmitted;
use App\Models\CompanySetting;
use App\Models\ContactMessage;
use App\Support\FormRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact', [
            'settings' => CompanySetting::current(),
        ]);
    }

    public function store(Request $request, \App\Services\Crm\WebsiteLeadBridge $crm): RedirectResponse
    {
        // The mini form in the site footer posts here too; its errors go in their own bag
        // so they show under the footer form, not on the full contact form.
        $fromFooter = $request->input('source') === 'footer';

        $data = $request->validateWithBag($fromFooter ? 'footer' : 'default', [
            'first_name' => FormRules::personName(),
            'last_name' => FormRules::personName(),
            'email' => FormRules::email(),
            'phone' => FormRules::mobile(),
            'message' => FormRules::message(),
            'hp_website' => FormRules::honeypot(),
        ], FormRules::messages(), ['phone' => 'mobile number']);
        unset($data['hp_website']);
        $data['name'] = $data['first_name'].' '.$data['last_name'];

        $contactMessage = ContactMessage::create($data + [
            'source' => $fromFooter ? 'footer' : 'contact',
            'status' => 'new',
        ]);

        // Footer "Quick enquiry" also opens a CRM lead (FR-1.3).
        if ($fromFooter) {
            $crm->quickInquiry($data, $request);
        }

        $settings = CompanySetting::current();
        $recipient = $settings->support_email ?: config('mail.from.address');

        try {
            Mail::to($recipient)->send(new ContactFormSubmitted(
                senderName: $data['name'],
                senderEmail: $data['email'],
                messageBody: $data['message'],
                senderPhone: $data['phone'],
            ));
        } catch (\Throwable $e) {
            // The message is saved in the admin inbox, so a mail failure shouldn't lose it.
            Log::error('Failed to send contact form notification email.', [
                'contact_message_id' => $contactMessage->id,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);
        }

        if ($fromFooter) {
            return back()->with('footer_status', "Thanks {$data['first_name']}, your message has been sent. We'll get back to you soon.");
        }

        return redirect()
            ->route('contact')
            ->with('status', "Thanks {$data['first_name']}, your message has been sent. We'll get back to you soon.");
    }
}
