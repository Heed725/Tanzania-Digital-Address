<?php

namespace App\Services;

use App\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use App\Data\SmsSendResult;

class DevelopmentSmsProvider implements SmsProviderInterface
{
    public function send(string $phone, string $message, string $messageType): SmsSendResult
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('Development SMS provider cannot run outside local/testing.');
        }

        $prefix = $messageType === 'phone_verification_otp' ? '[DEV OTP]' : '[DEV SMS]';
        Log::info($prefix.' '.$phone.' -> '.$message);

        return SmsSendResult::success('log');
    }

    public function sendOtp(string $phone, string $code): void { $this->send($phone, $code, 'phone_verification_otp'); }
}
