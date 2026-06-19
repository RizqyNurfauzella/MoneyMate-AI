<?php

namespace App\Infrastructure\WhatsApp;

use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

final readonly class TwilioWhatsAppMessenger
{
    public function send(string $to, string $message): bool
    {
        $sid = (string) config('services.twilio.account_sid');
        $token = (string) config('services.twilio.auth_token');
        $from = (string) config('services.twilio.whatsapp_from');

        if ($sid === '' || $token === '' || $from === '') {
            Log::warning('WhatsApp reply skipped because Twilio credentials are incomplete.', [
                'to' => $to,
            ]);

            return false;
        }

        try {
            $client = new Client($sid, $token);
            $client->messages->create($to, [
                'from' => $from,
                'body' => $message,
            ]);

            Log::info('Interactive WhatsApp insight sent.', [
                'to' => $to,
            ]);

            return true;
        } catch (\Throwable $exception) {
            Log::error('Interactive WhatsApp insight failed.', [
                'to' => $to,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
