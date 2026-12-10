<?php

use App\Jobs\QueueHeartbeat;
use Illuminate\Support\Facades\Http;

it('pings the heartbeat url when one is set', function () {
    Http::fake();
    config(['services.heartbeat.queue_url' => 'https://example.test/beat']);

    (new QueueHeartbeat)->handle();

    Http::assertSent(fn ($request) => $request->url() === 'https://example.test/beat');
});

it('does nothing without a heartbeat url', function () {
    Http::fake();
    config(['services.heartbeat.queue_url' => null]);

    (new QueueHeartbeat)->handle();

    Http::assertNothingSent();
});
