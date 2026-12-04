<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/**
 * Pings the Better Stack heartbeat. Scheduled every five minutes and run by the
 * queue worker, so a stopped worker (or scheduler) shows up as a missed beat.
 */
class QueueHeartbeat implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        if ($url = config('services.betterstack.queue_heartbeat_url')) {
            Http::timeout(10)->get($url)->throw();
        }
    }
}
