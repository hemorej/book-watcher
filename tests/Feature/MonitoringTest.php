<?php

use App\Jobs\QueueHeartbeat;
use App\Support\SentryScrubber;
use Illuminate\Support\Facades\Http;

it('pings the heartbeat url when one is set', function () {
    Http::fake();
    config(['services.betterstack.queue_heartbeat_url' => 'https://example.test/beat']);

    (new QueueHeartbeat)->handle();

    Http::assertSent(fn ($request) => $request->url() === 'https://example.test/beat');
});

it('does nothing without a heartbeat url', function () {
    Http::fake();
    config(['services.betterstack.queue_heartbeat_url' => null]);

    (new QueueHeartbeat)->handle();

    Http::assertNothingSent();
});

it('removes emails and sql values from error messages', function () {
    $message = "Failed for a.b@example.com (Connection: pgsql, SQL: select * from users where name = 'Secret')";

    expect(SentryScrubber::scrub($message))
        ->not->toContain('a.b@example.com')
        ->not->toContain('Secret');
});
