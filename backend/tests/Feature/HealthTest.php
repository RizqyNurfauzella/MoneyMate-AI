<?php

it('returns backend health metadata', function () {
    $response = $this->getJson('/api/health');

    $response->assertOk()
        ->assertJson([
            'service' => 'moneymate-backend',
            'status' => 'ok',
        ]);
});
