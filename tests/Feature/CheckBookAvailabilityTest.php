<?php

use App\Enums\BookStatus;
use App\Jobs\CheckBookAvailability;
use App\Mail\BookAvailable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('a notification that fails to send is sent by the next attempt', function () {
    config(['app.notification_recipient' => 'alerts@example.com']);
    Http::preventStrayRequests();
    Http::fake(['superlabo.com/*' => Http::response('<p>$53.00</p>')]);

    $book = User::factory()->create()->books()->create([
        'title' => 'Record', 'url' => 'https://superlabo.com/record', 'status' => BookStatus::Unavailable,
    ]);
    $run = fn () => app()->call([new CheckBookAvailability($book->fresh()), 'handle']);

    $mailer = Mail::getFacadeRoot();
    Mail::shouldReceive('to->send')->once()->andThrow(new RuntimeException('mail down'));

    expect($run)->toThrow(RuntimeException::class, 'mail down')
        ->and($book->fresh()->status)->toBe(BookStatus::Unavailable);

    Mail::swap($mailer);
    Mail::fake();
    $run();

    Mail::assertSent(BookAvailable::class, 1);
    expect($book->fresh()->status)->toBe(BookStatus::Available);
});

test('a check has time for every request and finishes before the queue retries it', function () {
    $job = new CheckBookAvailability(User::factory()->create()->books()->create(['url' => 'https://example.com']));

    expect($job->timeout)->toBeGreaterThan(6 * 15)
        ->toBeLessThan(config('queue.connections.database.retry_after'));
});
