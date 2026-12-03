<?php

return [

    /*
    | Your API key from portal.msitxpress.com (API Keys). Live keys start with
    | msitx_live_, test keys with msitx_test_ (no charge, canned replies).
    */
    'key' => env('MSITXPRESS_API_KEY'),

    /*
    | Each service answers on its own subdomain. Set MSITXPRESS_URL only to send
    | every service to one host (for example a local gateway).
    */
    'url' => env('MSITXPRESS_URL'),

    'urls' => [
        'account' => 'https://gateways.msitxpress.com/api/v1',
        'sms' => 'https://sms.msitxpress.com/api/v1',
        'ai' => 'https://ai.msitxpress.com/api/v1',
        'social' => 'https://social.msitxpress.com/api/v1',
    ],

    'timeout' => (int) env('MSITXPRESS_TIMEOUT', 30),

    // Retries on a dropped connection or "provider unavailable". Requests that
    // spend money only retry with an Idempotency-Key, so nothing is sent twice.
    'retries' => (int) env('MSITXPRESS_RETRIES', 2),

    'sms' => [
        // Your approved sender ID. Blank uses the account default.
        'sender_id' => env('MSITXPRESS_SMS_SENDER_ID'),
    ],

    'ai' => [
        'model' => env('MSITXPRESS_AI_MODEL', 'gpt-4.1-mini'),
    ],

    'social' => [
        // The secret returned when you registered your Social endpoint; signs the webhooks we send you.
        'webhook_secret' => env('MSITXPRESS_WEBHOOK_SECRET'),
    ],

];
