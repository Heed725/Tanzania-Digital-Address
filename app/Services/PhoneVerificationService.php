<?php

namespace App\Services;

use App\Models\PhoneVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PhoneVerificationService
{
    public const OTP_LIFETIME_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly PhoneNumberService $phoneNumberService,
        private readonly SmsService $smsService,
    ) {}

    public function normalize(string $phone): string
    {
        return $this->phoneNumberService->normalizeTanzaniaPhone($phone);
    }

    public function send(User $user, string $phone): void
    {
        $normalized = $this->normalize($phone);
        $recent = PhoneVerificationCode::where('user_id', $user->id)->latest()->first();
        if ($recent && $recent->created_at?->gt(now()->subSeconds(self::RESEND_COOLDOWN_SECONDS))) {
            throw ValidationException::withMessages(['phone' => 'Tuma tena baada ya sekunde 60.']);
        }

        [$record, $code] = DB::transaction(function () use ($user, $normalized) {
            PhoneVerificationCode::where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now()]);
            $code = (string) random_int(100000, 999999);
            $record = PhoneVerificationCode::create([
                'user_id' => $user->id,
                'phone' => $normalized,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::OTP_LIFETIME_MINUTES),
            ]);
            return [$record, $code];
        });

        try {
            $this->smsService->send($record->phone, "Namba yako ya uthibitisho ni {$code}. Itaisha baada ya dakika 5.", 'phone_verification_otp', $user);
        } catch (\Throwable) {
            $record->delete();
            throw ValidationException::withMessages(['phone' => 'OTP haikuweza kutumwa. Tafadhali jaribu tena.']);
        }
    }

    public function verify(User $user, string $code): void
    {
        $record = PhoneVerificationCode::where('user_id', $user->id)->whereNull('used_at')->latest()->first();
        if (!$record) throw ValidationException::withMessages(['code' => 'OTP haipatikani. Omba OTP mpya.']);
        if ($record->expires_at->isPast()) throw ValidationException::withMessages(['code' => 'OTP imekwisha muda. Omba OTP mpya.']);
        if ($record->attempts >= self::MAX_ATTEMPTS) throw ValidationException::withMessages(['code' => 'Umejaribu mara nyingi. Omba OTP mpya.']);

        if (!Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');
            app(RiskAssessmentService::class)->recordSecurityEvent($user, 'otp_failed', 'low', ['attempts' => $record->attempts]);
            if ($record->attempts >= self::MAX_ATTEMPTS) $record->update(['used_at' => now()]);
            throw ValidationException::withMessages(['code' => 'OTP si sahihi.']);
        }

        DB::transaction(function () use ($record, $user) {
            $record->update(['used_at' => now()]);
            $user->update(['phone' => $record->phone, 'phone_verified_at' => now()]);
        });
    }
}
