<?php

namespace App\Contracts;

use App\Data\SmsSendResult;

interface SmsProviderInterface
{
    public function send(string $phone, string $message, string $messageType): SmsSendResult;
}
