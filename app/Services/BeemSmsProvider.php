<?php

namespace App\Services;

use App\Contracts\SmsProviderInterface;
use App\Data\SmsSendResult;
use RuntimeException;

class BeemSmsProvider implements SmsProviderInterface
{
    public function send(string $phone, string $message, string $messageType): SmsSendResult
    {
        foreach (['api_key', 'secret_key', 'sender_id', 'base_url'] as $key) {
            if (blank(config("sms.drivers.beem.{$key}"))) {
                throw new RuntimeException('Beem SMS provider has not been configured.');
            }
        }

        // Transport intentionally remains disabled until confirmed official API documentation is supplied.
        throw new RuntimeException('Beem SMS transport requires confirmed provider documentation.');
    }
}
