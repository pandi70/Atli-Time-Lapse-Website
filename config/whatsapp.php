<?php

/*
| SRS §5.7 — optional WhatsApp Business API module (Meta Cloud API).
| Off until WHATSAPP_ENABLED=true and the phone-number id + access token are set.
| Templates must be created and approved in Meta Business Manager with exactly the
| body parameters listed below ({{1}}, {{2}}, …) before they can be sent.
*/

return [
    'enabled' => (bool) env('WHATSAPP_ENABLED', false),
    'base_url' => env('WHATSAPP_BASE_URL', 'https://graph.facebook.com'),
    'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
    // Webhook: X-Hub-Signature-256 is verified with the app secret; the verify token answers Meta's GET handshake.
    'app_secret' => env('WHATSAPP_APP_SECRET'),
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),

    'templates' => [
        'rfq_ack' => [
            'label' => 'RFQ acknowledgement',
            'name' => env('WHATSAPP_TPL_RFQ_ACK', 'rfq_acknowledgement'),
            'language' => env('WHATSAPP_TPL_LANGUAGE', 'en'),
            'header' => null,
            'params' => ['Customer name', 'Enquiry reference', 'Company name'],
        ],
        'quote_pdf' => [
            'label' => 'Quote PDF delivery',
            'name' => env('WHATSAPP_TPL_QUOTE', 'quote_delivery'),
            'language' => env('WHATSAPP_TPL_LANGUAGE', 'en'),
            'header' => 'document',
            'params' => ['Customer name', 'Quote number', 'Grand total'],
        ],
        'po_reminder' => [
            'label' => 'PO reminder',
            'name' => env('WHATSAPP_TPL_PO_REMINDER', 'po_reminder'),
            'language' => env('WHATSAPP_TPL_LANGUAGE', 'en'),
            'header' => null,
            'params' => ['Customer name', 'Quote number', 'Enquiry reference'],
        ],
        'payment_reminder' => [
            'label' => 'Payment reminder',
            'name' => env('WHATSAPP_TPL_PAYMENT_REMINDER', 'payment_reminder'),
            'language' => env('WHATSAPP_TPL_LANGUAGE', 'en'),
            'header' => null,
            'params' => ['Customer name', 'Invoice number', 'Balance due', 'Due date'],
        ],
    ],

    // Automatic reminders (php artisan crm:whatsapp-reminders, daily).
    'payment_reminder_every_days' => (int) env('WHATSAPP_PAYMENT_REMINDER_DAYS', 7),
    'auto_rfq_ack' => (bool) env('WHATSAPP_AUTO_RFQ_ACK', true),
];
