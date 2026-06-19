<?php

namespace App\Http\Controllers;

use App\Jobs\ParseTextJob;
use App\Jobs\ProcessOcrJob;
use App\Infrastructure\WhatsApp\WhatsAppRequestVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

final class WhatsAppWebhookController
{
    public function __construct(
        private readonly WhatsAppRequestVerifier $verifier,
    ) {
    }

    public function verify(Request $request): JsonResponse|Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($mode === 'subscribe' && $challenge !== null) {
            if (hash_equals((string) config('services.meta_whatsapp.verify_token'), (string) $token)) {
                return response((string) $challenge, 200)
                    ->header('Content-Type', 'text/plain');
            }

            Log::warning('Meta WhatsApp webhook verification failed', [
                'mode' => $mode,
                'has_token' => $token !== null,
            ]);

            return response()->json([
                'message' => 'Invalid WhatsApp webhook verify token.',
            ], 403);
        }

        return response()->json([
            'service' => 'moneymate-whatsapp-webhook',
            'status' => 'ready',
            'method' => 'POST',
            'message' => 'Webhook is ready. Configure your WhatsApp provider to send POST requests to this URL.',
        ]);
    }

    public function __invoke(Request $request): JsonResponse|Response
    {
        if (! $this->verifier->verify($request)) {
            return response()->json(['message' => 'Invalid WhatsApp webhook signature.'], 403);
        }

        $waId = (string) ($request->input('From') ?? $request->input('wa_id') ?? $request->input('from'));
        $body = trim((string) ($request->input('Body') ?? $request->input('message') ?? ''));
        $mediaUrl = $request->input('MediaUrl0') ?? $request->input('media_url');
        $mediaType = (string) ($request->input('MediaContentType0') ?? $request->input('media_type') ?? '');
        $isTwilioRequest = $request->has('From') || $request->has('MessageSid') || str_contains($waId, 'whatsapp:');

        if ($waId === '') {
            Log::warning('WhatsApp webhook missing sender', ['payload' => $request->all()]);

            return response()->json(['message' => 'ignored'], 202);
        }

        if ($mediaUrl && str_starts_with($mediaType, 'image/')) {
            ProcessOcrJob::dispatch($waId, (string) $mediaUrl);

            if ($isTwilioRequest) {
                return $this->twilioReply('Struk diterima. MoneyMate sedang membaca struknya. Setelah tercatat, aku kirim ringkasan dan insight keuanganmu.');
            }

            return response()->json(['message' => 'receipt queued'], 202);
        }

        if ($body !== '') {
            ParseTextJob::dispatch($waId, $body);

            if ($isTwilioRequest) {
                $transactionCount = count($this->splitTransactionLines($body));
                $message = $transactionCount > 1
                    ? "Siap, {$transactionCount} transaksi sedang diproses. Sebentar lagi aku kirim ringkasan, insight hemat/boros, dan link dashboard kamu."
                    : 'Siap, transaksi sedang diproses. Sebentar lagi aku kirim ringkasan, insight hemat/boros, dan link dashboard kamu.';

                return $this->twilioReply($message);
            }

            return response()->json(['message' => 'text queued'], 202);
        }

        if ($isTwilioRequest) {
            return $this->twilioReply('Kirim transaksi seperti: beli kopi 58000 hari ini. Untuk struk, kirim foto struknya.');
        }

        return response()->json(['message' => 'no actionable content'], 202);
    }

    private function twilioReply(string $message): Response
    {
        $safeMessage = htmlspecialchars($message, ENT_XML1 | ENT_COMPAT, 'UTF-8');

        return response("<Response><Message>{$safeMessage}</Message></Response>", 200)
            ->header('Content-Type', 'text/xml');
    }

    private function splitTransactionLines(string $body): array
    {
        return array_values(array_filter(
            array_map(fn (string $line): string => trim($line, " -\t"), preg_split('/\R/', $body) ?: []),
            fn (string $line): bool => $line !== '',
        ));
    }
}
