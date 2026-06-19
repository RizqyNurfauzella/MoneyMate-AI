<?php

namespace App\Http\Controllers;

use App\Jobs\ParseTextJob;
use App\Jobs\ProcessOcrJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class WhatsAppWebhookController
{
    public function __invoke(Request $request): JsonResponse
    {
        $waId = (string) ($request->input('From') ?? $request->input('wa_id') ?? $request->input('from'));
        $body = trim((string) ($request->input('Body') ?? $request->input('message') ?? ''));
        $mediaUrl = $request->input('MediaUrl0') ?? $request->input('media_url');
        $mediaType = (string) ($request->input('MediaContentType0') ?? $request->input('media_type') ?? '');

        if ($waId === '') {
            Log::warning('WhatsApp webhook missing sender', ['payload' => $request->all()]);

            return response()->json(['message' => 'ignored'], 202);
        }

        if ($mediaUrl && str_starts_with($mediaType, 'image/')) {
            ProcessOcrJob::dispatch($waId, (string) $mediaUrl);

            return response()->json(['message' => 'receipt queued'], 202);
        }

        if ($body !== '') {
            ParseTextJob::dispatch($waId, $body);

            return response()->json(['message' => 'text queued'], 202);
        }

        return response()->json(['message' => 'no actionable content'], 202);
    }
}
