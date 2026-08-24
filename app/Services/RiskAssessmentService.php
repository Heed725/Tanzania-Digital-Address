<?php

namespace App\Services;

use App\Models\AddressTransferRequest;
use App\Models\AddressVerificationRequest;
use App\Models\IdentityProfile;
use App\Models\PhoneVerificationCode;
use App\Models\SecurityEvent;
use App\Models\User;

class RiskAssessmentService
{
    public function assessUser(User $user): array
    {
        $flags = [];
        $score = 0;
        $window = now()->subMinutes(config('risk.address_registration_window_minutes'));
        if ($user->addresses()->where('created_at', '>=', $window)->count() > config('risk.address_registration_limit')) {
            $flags[] = 'rapid_address_registrations';
            $score += 25;
        }if (SecurityEvent::where('user_id', $user->id)->where('event_type', 'address_claim_failed')->where('created_at', '>=', now()->subHour())->count() > config('risk.claim_attempt_limit')) {
            $flags[] = 'rapid_claim_attempts';
            $score += 20;
        }if (AddressTransferRequest::where('from_user_id', $user->id)->where('created_at', '>=', now()->subHour())->count() > config('risk.transfer_limit')) {
            $flags[] = 'rapid_transfer_attempts';
            $score += 20;
        }if (PhoneVerificationCode::where('user_id', $user->id)->where('attempts', '>=', config('risk.otp_failure_limit'))->exists()) {
            $flags[] = 'excessive_otp_failures';
            $score += 25;
        }$rejections = AddressVerificationRequest::where('user_id', $user->id)->where('status', 'rejected')->count() + ($user->identityProfile?->verification_status === 'rejected' ? 1 : 0);
        if ($rejections >= config('risk.rejection_threshold')) {
            $flags[] = 'repeated_verification_rejections';
            $score += 20;
        }$hash = $user->identityProfile?->identity_reference_hash;
        if ($hash && IdentityProfile::where('identity_reference_hash', $hash)->where('user_id', '<>', $user->id)->exists()) {
            $flags[] = 'multiple_accounts_same_identity_reference';
            $score += 50;
            $this->recordSecurityEvent($user, 'identity_duplicate_detected', 'high');
        }$level = $score >= 50 ? 'high' : ($score >= 20 ? 'medium' : 'low');
        $user->update(['risk_level' => $level, 'risk_assessed_at' => now()]);

        return ['risk_score' => min($score, 100), 'risk_level' => $level, 'risk_flags' => $flags];
    }

    public function recordSecurityEvent(?User $user, string $type, string $level = 'low', array $metadata = [], ?string $ip = null): SecurityEvent
    {
        return SecurityEvent::create(['user_id' => $user?->id, 'event_type' => $type, 'risk_level' => $level, 'ip_address' => $ip, 'metadata' => $metadata ?: null]);
    }
}
