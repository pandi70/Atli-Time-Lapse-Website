@extends('admin.layouts.app')

@section('title', $source['singular'])

@section('content')
    @php
        // Leads with a full edit form use a dedicated status route; the other inboxes use update.
        $statusRoute = Route::has($source['route'].'.status') ? $source['route'].'.status' : $source['route'].'.update';
        $mailConfigured = \App\Support\AdminInbox::mailConfigured($settings);
        $replyTemplate = \App\Support\AdminInbox::replyTemplate($key, $item, auth()->user(), $settings);
        $repliedStatus = \App\Support\AdminInbox::repliedStatus($key);
    @endphp
    <div class="page-head">
        <div>
            <h1>
                <x-admin.icon :name="$source['icon']" class="head-icon" />
                {{ $item->inboxTitle() }}
                <x-admin.status-badge :status="$item->status" :label="$item->statusLabel()" />
            </h1>
            <p class="page-sub">{{ $source['singular'] }} · received {{ $item->created_at->format('d M Y, H:i') }} ({{ $item->created_at->diffForHumans() }})</p>
        </div>

        <div class="page-actions">
            <a href="{{ \App\Support\AdminInbox::listUrl($key) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a>
            <x-admin.delete-button :action="route($source['route'].'.destroy', $item)" label="Delete" />
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="identification" /> Details</h2></div>
                <dl class="detail-list">
                    @foreach ($item->detailFields() as $label => $value)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>
                                @if (blank($value))
                                    <span class="muted">—</span>
                                @elseif ($label === 'Email')
                                    <span class="break-all">{{ $value }}</span>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-accent btn-sm" data-reply-open><x-admin.icon name="envelope" /> Reply by email</button>
                                    </div>
                                @elseif ($label === 'Website')
                                    <a class="link" href="{{ $value }}" target="_blank" rel="noopener noreferrer">{{ $value }}</a>
                                @elseif ($label === 'Phone')
                                    <a class="link" href="tel:{{ preg_replace('/[^0-9+]/', '', $value) }}">{{ $value }}</a>
                                @else
                                    {{ $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if ($body = $item->inboxBody())
                <div class="card">
                    <div class="card-header"><h2><x-admin.icon name="chat-bubble-bottom-center-text" /> {{ $key === 'quote-requests' ? 'Project requirements' : 'Message' }}</h2></div>
                    <div class="card-body message-body">{{ $body }}</div>
                </div>
            @endif
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="bolt" /> Quick status</h2></div>
                <div class="card-body quick-status">
                    @foreach ($item::statuses() as $value => $label)
                        <form method="POST" action="{{ route($statusRoute, $item) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="{{ $value }}">
                            <button type="submit" class="btn btn-sm {{ $item->status === $value ? 'btn-primary' : 'btn-light' }}" {{ $item->status === $value ? 'disabled' : '' }}>
                                @if ($item->status === $value) <x-admin.icon name="check" /> @endif {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>

            <form data-validate novalidate method="POST" action="{{ route($statusRoute, $item) }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-header"><h2><label for="admin_notes"><x-admin.icon name="pencil-square" /> Internal notes</label></h2></div>
                <div class="card-body space-y-3">
                    <input type="hidden" name="status" value="{{ $item->status }}">
                    <textarea id="admin_notes" name="admin_notes" maxlength="5000" data-counter rows="6" class="form-control" placeholder="Only visible to admins, e.g. follow-up details, who is handling it…">{{ old('admin_notes', $item->admin_notes) }}</textarea>
                    <div class="flex items-center justify-between gap-2">
                        <span class="help">Last updated {{ $item->updated_at->diffForHumans() }}</span>
                        <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Save notes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Reply composer (only rendered when SMTP is configured) --}}
    @if ($mailConfigured)
        <div class="modal" id="replyModal" role="dialog" aria-modal="true" aria-labelledby="replyTitle" hidden>
            <div class="modal-backdrop" data-reply-close></div>
            <form data-validate novalidate method="POST" action="{{ route('admin.inbox.reply', [$key, $item->getKey()]) }}" class="modal-panel" id="replyForm">
                @csrf
                <div class="modal-head">
                    <h2 id="replyTitle"><x-admin.icon name="envelope" /> Reply to {{ $item->inboxTitle() }}</h2>
                    <button type="button" class="spec-remove" data-reply-close title="Close"><x-admin.icon name="x-mark" /></button>
                </div>

                <div class="modal-body space-y-3">
                    <div class="mail-from">
                        <x-admin.icon name="paper-airplane" />
                        Sent from <strong>{{ $settings->mail_from_name ?: $settings->company_name }} &lt;{{ $settings->mail_from_address }}&gt;</strong>
                        @if ($settings->support_email) · replies go to {{ $settings->support_email }} @endif
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="reply_to" class="form-label">To <span class="req">*</span></label>
                            <input type="email" name="reply_to" id="reply_to" maxlength="150" autocomplete="email" required class="form-control" value="{{ old('reply_to', $item->replyEmail()) }}">
                        </div>
                        <div>
                            <label for="reply_cc" class="form-label">CC</label>
                            <input type="email" name="reply_cc" id="reply_cc" maxlength="150" autocomplete="email" class="form-control" value="{{ old('reply_cc') }}" placeholder="Optional">
                        </div>
                    </div>

                    <div>
                        <label for="reply_subject" class="form-label">Subject <span class="req">*</span></label>
                        <input type="text" name="reply_subject" id="reply_subject" minlength="3" required maxlength="255" class="form-control"
                            value="{{ old('reply_subject', $replyTemplate['subject']) }}" data-default="{{ $replyTemplate['subject'] }}">
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="reply_message" class="form-label">Message <span class="req">*</span></label>
                            <button type="button" class="link small" data-reply-reset><x-admin.icon name="arrow-path" class="inline size-3.5" /> Reset to template</button>
                        </div>
                        <textarea name="reply_message" id="reply_message" minlength="10" maxlength="20000" rows="14" required class="form-control mail-body"
                            data-default="{{ $replyTemplate['body'] }}">{{ old('reply_message', $replyTemplate['body']) }}</textarea>
                        <p class="help mt-1">Replace the text in [square brackets] before sending.</p>
                    </div>

                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        @if ($repliedStatus && $item->isNew())
                            <label class="form-check"><input type="checkbox" name="mark_status" value="1" checked>
                                Mark as “{{ $item::statuses()[$repliedStatus] }}” after sending</label>
                        @endif
                        <label class="form-check"><input type="checkbox" name="copy_me" value="1" {{ old('copy_me') ? 'checked' : '' }}>
                            Send a copy to me ({{ auth()->user()->email }})</label>
                    </div>
                </div>

                <div class="modal-foot">
                    <span class="help">A note is added to the internal notes when the email is sent.</span>
                    <div class="flex gap-2">
                        <button type="button" class="btn btn-outline" data-reply-close>Cancel</button>
                        <button type="submit" class="btn btn-primary" data-reply-send><x-admin.icon name="paper-airplane" /> Send email</button>
                    </div>
                </div>
            </form>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(() => {
    const configured = @json($mailConfigured);
    const settingsUrl = @json(route('admin.email-settings.edit'));
    const modal = document.getElementById('replyModal');

    const notConfigured = () => {
        const text = 'Email sending is not set up yet. Add your SMTP server details in Email Configuration to send replies from the admin panel.';
        if (!window.Swal) { if (confirm(text + '\n\nOpen Email Configuration now?')) location.href = settingsUrl; return; }
        Swal.fire({
            icon: 'error', title: 'Email is not configured', text,
            showCancelButton: true, confirmButtonText: 'Open Email Configuration', cancelButtonText: 'Close',
            confirmButtonColor: '#1e293b', reverseButtons: true,
        }).then((r) => { if (r.isConfirmed) location.href = settingsUrl; });
    };

    const open = () => {
        if (!configured) return notConfigured();
        modal.hidden = false;
        document.body.classList.add('modal-open');
        setTimeout(() => document.getElementById('reply_message').focus(), 50);
    };
    const close = () => { modal.hidden = true; document.body.classList.remove('modal-open'); };

    document.querySelectorAll('[data-reply-open]').forEach((b) => b.addEventListener('click', open));

    if (modal) {
        modal.querySelectorAll('[data-reply-close]').forEach((b) => b.addEventListener('click', close));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) close(); });
        modal.querySelector('[data-reply-reset]').addEventListener('click', () => {
            ['reply_subject', 'reply_message'].forEach((id) => { const el = document.getElementById(id); el.value = el.dataset.default; });
        });
        document.getElementById('replyForm').addEventListener('submit', (e) => {
            const body = document.getElementById('reply_message').value;
            if (/\[(Add|Write|Confirm)[^\]]*\]/.test(body) && !confirm('The message still contains placeholder text in [square brackets]. Send anyway?')) {
                e.preventDefault();
                return;
            }
            // Wait for the field validator: it cancels the submit if a field is invalid.
            setTimeout(() => {
                if (e.defaultPrevented) return;
                const btn = e.target.querySelector('[data-reply-send]');
                btn.disabled = true;
                btn.textContent = 'Sending…';
            }, 0);
        });
    }

    // Open straight away when coming from the list's reply button, or after a failed send.
    if (@json((bool) session('reply_open') || $errors->has('reply_to') || $errors->has('reply_subject') || $errors->has('reply_message') || $errors->has('reply_cc')) || location.hash === '#reply') {
        setTimeout(open, 300);
    }
})();
</script>
@endpush
