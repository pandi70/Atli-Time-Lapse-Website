<?php

namespace App\Http\Controllers;

use App\Mail\ContactFormSubmitted;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact', [
            'settings' => CompanySetting::current(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // The mini form in the site footer posts here too; its errors go in their own bag
        // so they show under the footer form, not on the full contact form.
        $fromFooter = $request->input('source') === 'footer';

        $data = $request->validateWithBag($fromFooter ? 'footer' : 'default', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $settings = CompanySetting::current();
        $recipient = $settings->support_email ?: config('mail.from.address');

        Mail::to($recipient)->send(new ContactFormSubmitted(
            senderName: $data['name'],
            senderEmail: $data['email'],
            messageBody: $data['message'],
        ));

        if ($fromFooter) {
            return back()->with('footer_status', "Thanks {$data['name']}, your message has been sent. We'll get back to you soon.");
        }

        return redirect()
            ->route('contact')
            ->with('status', "Thanks {$data['name']}, your message has been sent. We'll get back to you soon.");
    }
}
