<?php

use App\Jobs\ParseTextJob;
use Illuminate\Support\Facades\Queue;

it('returns a friendly webhook status for browser visits', function () {
    $response = $this->getJson('/api/webhooks/whatsapp');

    $response->assertOk()
        ->assertJson([
            'service' => 'moneymate-whatsapp-webhook',
            'status' => 'ready',
            'method' => 'POST',
        ]);
});

it('responds to Meta webhook verification challenge', function () {
    config()->set('services.meta_whatsapp.verify_token', 'verify-me');

    $response = $this->get('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=abc123');

    $response->assertOk()
        ->assertSeeText('abc123');
});

it('rejects invalid Meta webhook verification token', function () {
    config()->set('services.meta_whatsapp.verify_token', 'verify-me');

    $response = $this->getJson('/api/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=abc123');

    $response->assertForbidden()
        ->assertJson([
            'message' => 'Invalid WhatsApp webhook verify token.',
        ]);
});

it('returns a Twilio WhatsApp acknowledgement for inbound messages', function () {
    Queue::fake();

    $response = $this->post('/api/webhooks/whatsapp', [
        'From' => 'whatsapp:+628123456789',
        'Body' => 'beli kopi 58000 hari ini',
        'MessageSid' => 'SM123',
    ]);

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/xml; charset=UTF-8')
        ->assertSee('<Response><Message>Siap, transaksi sedang diproses. Sebentar lagi aku kirim ringkasan, insight hemat/boros, dan link dashboard kamu.</Message></Response>', false);

    Queue::assertPushed(ParseTextJob::class);
});

it('returns a multi-transaction Twilio acknowledgement for multiline messages', function () {
    Queue::fake();

    $response = $this->post('/api/webhooks/whatsapp', [
        'From' => 'whatsapp:+628123456789',
        'Body' => "beli bensin 50000 hari ini\ngaji kantor 7000000 tanggal 19 juni\nbayar listrik 350000 kemarin",
        'MessageSid' => 'SM124',
    ]);

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/xml; charset=UTF-8')
        ->assertSee('<Response><Message>Siap, 3 transaksi sedang diproses. Sebentar lagi aku kirim ringkasan, insight hemat/boros, dan link dashboard kamu.</Message></Response>', false);

    Queue::assertPushed(ParseTextJob::class);
});

it('rejects unsigned WhatsApp webhooks when signature validation is enabled', function () {
    config()->set('services.whatsapp_webhook.validate_signature', true);
    Queue::fake();

    $response = $this->post('/api/webhooks/whatsapp', [
        'From' => 'whatsapp:+628123456789',
        'Body' => 'beli kopi 58000 hari ini',
        'MessageSid' => 'SM125',
    ]);

    $response->assertForbidden()
        ->assertJson([
            'message' => 'Invalid WhatsApp webhook signature.',
        ]);

    Queue::assertNothingPushed();
});
