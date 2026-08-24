<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class StagingProbeJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $marker) {}

    public function handle(): void
    {
        if (! app()->environment('staging')) {
            return;
        }

        Cache::put('staging_queue_probe', $this->marker, now()->addMinutes(5));
    }
}
