<?php

namespace App\Services;

use App\Contracts\SmsProviderInterface;
use RuntimeException;
use App\Data\SmsSendResult;

class ProductionSmsProvider implements SmsProviderInterface
{
    public function send(string $phone, string $message, string $messageType): SmsSendResult
    {
        // Add a documented vendor adapter here; never guess an endpoint or log the OTP.
        throw new RuntimeException('Production SMS provider has not been configured.');
    }

    public function sendOtp(string $phone, string $code): void { $this->send($phone, $code, 'phone_verification_otp'); }
}
