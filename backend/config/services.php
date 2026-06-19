<?php

return [
    'ai_engine' => [
        'url' => env('AI_ENGINE_URL', 'http://ai-engine:5001'),
        'timeout' => env('AI_ENGINE_TIMEOUT', 20),
    ],
    'ocr_engine' => [
        'url' => env('OCR_ENGINE_URL', 'http://ocr-engine:5002'),
        'timeout' => env('OCR_ENGINE_TIMEOUT', 60),
    ],
    'google_sheets' => [
        'enabled' => env('GOOGLE_SHEETS_ENABLED', false),
        'credentials' => env('GOOGLE_APPLICATION_CREDENTIALS'),
    ],
    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
    ],
    'meta_whatsapp' => [
        'token' => env('META_WHATSAPP_TOKEN'),
    ],
];
