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
        'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID'),
        'range' => env('GOOGLE_SHEETS_RANGE', 'Transactions!A:K'),
    ],
    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
        'webhook_url' => env('TWILIO_WEBHOOK_URL'),
    ],
    'meta_whatsapp' => [
        'token' => env('META_WHATSAPP_TOKEN'),
        'verify_token' => env('META_WHATSAPP_VERIFY_TOKEN', 'moneymate-verify-token'),
        'app_secret' => env('META_WHATSAPP_APP_SECRET'),
    ],
    'whatsapp_webhook' => [
        'validate_signature' => env('WHATSAPP_VALIDATE_SIGNATURE', false),
    ],
];
