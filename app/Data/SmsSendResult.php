<?php

namespace App\Data;

final readonly class SmsSendResult
{
    public function __construct(
        public bool $success,
        public string $provider,
        public ?string $providerMessageId = null,
        public string $status = 'sent',
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
    ) {}

    public static function success(string $provider, ?string $providerMessageId = null): self
    {
        return new self(true, $provider, $providerMessageId, 'sent');
    }

    public static function failure(string $provider, string $message, ?string $code = null): self
    {
        return new self(false, $provider, null, 'failed', $code, $message);
    }
}
