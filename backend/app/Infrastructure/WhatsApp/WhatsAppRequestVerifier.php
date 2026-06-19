<?php

namespace App\Infrastructure\WhatsApp;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Twilio\Security\RequestValidator;

final readonly class WhatsAppRequestVerifier
{
    public function verify(Request $request): bool
    {
        if (! (bool) config('services.whatsapp_webhook.validate_signature')) {
            return true;
        }

        if ($request->headers->has('X-Twilio-Signature')) {
            return $this->verifyTwilio($request);
        }

        if ($request->headers->has('X-Hub-Signature-256')) {
            return $this->verifyMeta($request);
        }

        Log::warning('WhatsApp webhook rejected because signature header is missing.');

        return false;
    }

    private function verifyTwilio(Request $request): bool
    {
        $token = (string) config('services.twilio.auth_token');
        $signature = (string) $request->header('X-Twilio-Signature');
        $url = (string) (config('services.twilio.webhook_url') ?: $request->fullUrl());

        if ($token === '' || $signature === '') {
            Log::warning('Twilio webhook rejected because verifier config is incomplete.');

            return false;
        }

        $isValid = (new RequestValidator($token))->validate($signature, $url, $request->request->all());

        if (! $isValid) {
            Log::warning('Twilio webhook signature validation failed.', [
                'url' => $url,
            ]);
        }

        return $isValid;
    }

    private function verifyMeta(Request $request): bool
    {
        $secret = (string) config('services.meta_whatsapp.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256');

        if ($secret === '' || $signature === '') {
            Log::warning('Meta webhook rejected because verifier config is incomplete.');

            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        $isValid = hash_equals($expected, $signature);

        if (! $isValid) {
            Log::warning('Meta webhook signature validation failed.');
        }

        return $isValid;
    }
}
