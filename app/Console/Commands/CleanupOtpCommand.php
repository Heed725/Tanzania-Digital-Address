<?php

namespace App\Console\Commands;

use App\Models\PhoneVerificationCode;
use Illuminate\Console\Command;

class CleanupOtpCommand extends Command
{
    protected $signature = 'otp:cleanup';
    protected $description = 'Delete expired or used phone verification codes';

    public function handle(): int
    {
        $deleted = PhoneVerificationCode::whereNotNull('used_at')
            ->orWhere('expires_at', '<', now())
            ->delete();
        $this->info("{$deleted} OTP record(s) removed.");
        return self::SUCCESS;
    }
}
