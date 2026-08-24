<?php

namespace App\Services;

use App\Contracts\SmsProviderInterface;
use App\Jobs\SendSmsJob;
use App\Models\SmsMessage;
use App\Models\User;
use RuntimeException;
use Throwable;

class SmsService
{
    public function __construct(private readonly SmsProviderInterface $provider) {}

    public function send(string $phone, string $message, string $messageType, ?User $user = null): SmsMessage
    {
        $record = $this->createRecord($phone, $messageType, $user, 'sending');
        return $this->deliver($record, $message);
    }

    public function queue(string $phone, string $message, string $messageType, ?User $user = null): SmsMessage
    {
        $record = $this->createRecord($phone, $messageType, $user, 'queued');
        SendSmsJob::dispatch($record->id, $message)->afterCommit();
        return $record->fresh();
    }

    public function deliver(SmsMessage $record, string $message): SmsMessage
    {
        $record->update(['status' => 'sending', 'attempts' => $record->attempts + 1, 'last_error' => null, 'failed_at' => null]);
        try {
            $result = $this->provider->send($record->phone, $message, $record->message_type);
            if (!$result->success) {
                throw new RuntimeException($result->errorMessage ?: 'SMS provider rejected the message.');
            }
            return $this->recordSuccess($record, $result->providerMessageId, $result->provider);
        } catch (Throwable $exception) {
            $this->recordFailure($record, $this->safeError($exception));
            throw $exception;
        }
    }

    public function recordSuccess(SmsMessage $record, ?string $providerMessageId, string $provider): SmsMessage
    {
        $record->update(['provider' => $provider, 'provider_message_id' => $providerMessageId, 'status' => 'sent', 'sent_at' => now(), 'failed_at' => null, 'last_error' => null]);
        return $record->fresh();
    }

    public function recordFailure(SmsMessage $record, string $error): SmsMessage
    {
        $record->update(['status' => 'failed', 'last_error' => mb_substr($error, 0, 500), 'failed_at' => now()]);
        return $record->fresh();
    }

    private function createRecord(string $phone, string $messageType, ?User $user, string $status): SmsMessage
    {
        return SmsMessage::create(['user_id' => $user?->id, 'phone' => $phone, 'message_type' => $messageType, 'provider' => (string) config('sms.driver', 'log'), 'status' => $status, 'metadata' => null]);
    }

    private function safeError(Throwable $exception): string
    {
        return match (true) {
            str_contains($exception->getMessage(), 'not been configured') => 'SMS provider has not been configured.',
            str_contains($exception->getMessage(), 'confirmed provider documentation') => 'SMS provider transport is not enabled.',
            str_contains($exception->getMessage(), 'cannot run outside') => 'Development SMS driver is disabled in this environment.',
            default => 'SMS provider delivery failed.',
        };
    }
}
