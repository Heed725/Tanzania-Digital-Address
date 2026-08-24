<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use App\Services\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $smsMessageId, private readonly string $message) {}

    public function backoff(): array { return [30, 120, 300]; }

    public function handle(SmsService $smsService): void
    {
        $smsService->deliver(SmsMessage::findOrFail($this->smsMessageId), $this->message);
    }

    public function failed(?Throwable $exception): void
    {
        SmsMessage::whereKey($this->smsMessageId)->update(['status' => 'failed', 'failed_at' => now()]);
    }
}
