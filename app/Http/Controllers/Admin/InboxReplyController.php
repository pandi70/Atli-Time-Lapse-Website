<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Mail\AdminReply;
use App\Models\CompanySetting;
use App\Support\AdminInbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends an email reply to an inbox item from the admin panel, using the SMTP details
 * saved in Email Configuration.
 */
class InboxReplyController extends Controller
{
    public function store(Request $request, string $source, string $id): RedirectResponse
    {
        abort_unless(array_key_exists($source, AdminInbox::sources()), 404);

        $item = AdminInbox::source($source)['model']::findOrFail($id);
        $settings = CompanySetting::current();

        if (! AdminInbox::mailConfigured($settings)) {
            return back()->with('error', 'Email sending is not configured. Add your SMTP details in Settings → Email Configuration, then try again.');
        }

        $data = $request->validate([
            'reply_to' => FormRules::email(),
            'reply_cc' => [...FormRules::email(required: false), 'different:reply_to'],
            'reply_subject' => ['required', 'string', 'min:3', 'max:200'],
            'reply_message' => ['required', 'string', 'min:10', 'max:20000'],
        ], FormRules::messages(), [
            'reply_to' => 'recipient', 'reply_cc' => 'CC', 'reply_subject' => 'subject', 'reply_message' => 'message',
        ]);

        try {
            $mail = Mail::to($data['reply_to']);
            if (filled($data['reply_cc'] ?? null)) {
                $mail->cc($data['reply_cc']);
            }
            if ($request->boolean('copy_me') && $request->user()?->email) {
                $mail->bcc($request->user()->email);
            }
            $mail->send(new AdminReply($data['reply_subject'], $data['reply_message'], $settings));
        } catch (\Throwable $e) {
            Log::error('Admin reply email failed.', ['source' => $source, 'id' => $item->getKey(), 'error' => $e->getMessage()]);

            return back()->withInput()->with('reply_open', true)
                ->with('error', 'The email could not be sent: '.$e->getMessage().' Check Settings → Email Configuration and use "Send test email" there.');
        }

        // Keep a record of the reply in the internal notes, and move the status on if asked.
        $log = '['.now()->format('d M Y, H:i').'] Email reply sent by '.($request->user()?->name ?? 'admin')
            .' to '.$data['reply_to'].': "'.$data['reply_subject'].'"';
        $updates = ['admin_notes' => trim(($item->admin_notes ? $item->admin_notes."\n" : '').$log)];

        if ($request->boolean('mark_status') && ($status = AdminInbox::repliedStatus($source)) && $item->status === 'new') {
            $updates['status'] = $status;
        }

        $item->update($updates);

        return back()->with('status', 'Reply sent to '.$data['reply_to'].'.');
    }
}
