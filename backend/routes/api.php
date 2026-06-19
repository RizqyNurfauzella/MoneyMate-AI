<?php

use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'service' => 'moneymate-backend',
        'status' => 'ok',
        'dependencies' => [
            'database' => config('database.default'),
            'queue' => config('queue.default'),
            'cache' => config('cache.default'),
            'ai_engine' => config('services.ai_engine.url'),
            'ocr_engine' => config('services.ocr_engine.url'),
        ],
    ]);
});

Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', WhatsAppWebhookController::class);
