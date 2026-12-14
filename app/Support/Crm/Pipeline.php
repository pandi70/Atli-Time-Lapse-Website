<?php

namespace App\Support\Crm;

/**
 * The 10 lead stages, their transitions and SLA behaviour (SRS §3.1).
 */
class Pipeline
{
    public const NEW_RFQ = 'new_rfq';
    public const UNDER_REVIEW = 'under_review';
    public const PENDING_APPROVAL = 'pending_approval';
    public const QUOTE_SENT = 'quote_sent';
    public const NEGOTIATION = 'negotiation';
    public const VERBAL = 'verbal_confirmation';
    public const WON = 'order_won';
    public const ON_HOLD = 'on_hold';
    public const LOST = 'closed_lost';
    public const JUNK = 'junk';

    /** stage => [label, colour, SLA kind (null = no SLA clock)] */
    public const STAGES = [
        self::NEW_RFQ => ['New RFQ', '#2563eb', 'quote_response'],
        self::UNDER_REVIEW => ['Under Review / Info Awaited', '#7c3aed', 'quote_response'],
        self::PENDING_APPROVAL => ['Pending Approval', '#db2777', 'approval'],
        self::QUOTE_SENT => ['Quote Sent', '#0891b2', 'follow_up'],
        self::NEGOTIATION => ['Negotiation / Revision', '#ea580c', 'revision'],
        self::VERBAL => ['Verbal Confirmation / PO Awaited', '#ca8a04', null],
        self::WON => ['Order Won (PO Received)', '#16a34a', null],
        self::ON_HOLD => ['On Hold / Future Project', '#64748b', null],
        self::LOST => ['Closed Lost', '#dc2626', null],
        self::JUNK => ['Junk / Spam', '#94a3b8', null],
    ];

    /** Normal transitions anyone with leads.update may make. */
    public const TRANSITIONS = [
        self::NEW_RFQ => [self::UNDER_REVIEW, self::QUOTE_SENT, self::ON_HOLD, self::JUNK, self::LOST],
        self::UNDER_REVIEW => [self::QUOTE_SENT, self::ON_HOLD, self::LOST, self::JUNK],
        self::PENDING_APPROVAL => [self::QUOTE_SENT, self::UNDER_REVIEW],
        self::QUOTE_SENT => [self::NEGOTIATION, self::VERBAL, self::ON_HOLD, self::LOST],
        self::NEGOTIATION => [self::QUOTE_SENT, self::PENDING_APPROVAL, self::VERBAL, self::ON_HOLD, self::LOST],
        self::VERBAL => [self::WON, self::NEGOTIATION, self::ON_HOLD, self::LOST],
        self::WON => [],
        self::ON_HOLD => [self::UNDER_REVIEW, self::QUOTE_SENT, self::NEGOTIATION, self::LOST],
        self::LOST => [],
        self::JUNK => [],
    ];

    /** Reopen paths, Central Admin only, with a mandatory audit reason. */
    public const REOPEN = [
        self::WON => [self::VERBAL, self::NEGOTIATION],
        self::LOST => [self::NEW_RFQ, self::NEGOTIATION],
        self::JUNK => [self::NEW_RFQ],
    ];

    /** Stages reached only through a specific action, never from the stage dropdown. */
    public const ACTION_ONLY = [
        self::WON => 'Upload the customer PO to mark the order won.',
        self::PENDING_APPROVAL => 'Submit a quote for approval to move here (Phase 2).',
    ];

    public const CLOSED = [self::WON, self::LOST, self::JUNK];

    public const LOSS_REASONS = [
        'competitor_price' => 'Chose competitor: price',
        'competitor_features' => 'Chose competitor: features',
        'project_cancelled' => 'Project cancelled',
        'budget' => 'No budget / budget cut',
        'unresponsive' => 'Customer went unresponsive',
        'requirement_mismatch' => 'Requirement not a fit',
        'other' => 'Other',
    ];

    public const SOURCES = [
        'website_rfq' => 'Website RFQ',
        'website_quick_inquiry' => 'Website Quick Inquiry',
        'phone' => 'Phone',
        'whatsapp' => 'WhatsApp',
        'email' => 'Direct Email',
        'referral' => 'Referral',
        'walk_in' => 'Walk-in',
    ];

    public const MANUAL_SOURCES = ['phone', 'whatsapp', 'email', 'referral', 'walk_in'];

    public static function label(string $stage): string
    {
        return self::STAGES[$stage][0] ?? ucfirst(str_replace('_', ' ', $stage));
    }

    public static function color(string $stage): string
    {
        return self::STAGES[$stage][1] ?? '#64748b';
    }

    public static function slaKind(string $stage): ?string
    {
        return self::STAGES[$stage][2] ?? null;
    }

    public static function isClosed(string $stage): bool
    {
        return in_array($stage, self::CLOSED, true);
    }

    /** @return array<int, string> */
    public static function nextStages(string $from, bool $canReopen): array
    {
        $next = self::TRANSITIONS[$from] ?? [];
        if ($canReopen) {
            $next = array_merge($next, self::REOPEN[$from] ?? []);
        }

        return array_values(array_unique($next));
    }

    public static function isReopen(string $from, string $to): bool
    {
        return in_array($to, self::REOPEN[$from] ?? [], true);
    }
}
