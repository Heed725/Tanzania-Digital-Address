<?php

namespace App\Services;

use App\Models\IdentityEvidence;
use App\Models\IdentityProfile;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class IdentityService
{
    public function __construct(private readonly RiskAssessmentService $risk, private readonly AddressNotificationService $notifications) {}

    public function submit(User $user, array $data, array $files): IdentityProfile
    {
        $normalized = preg_replace('/[^A-Z0-9]/', '', strtoupper($data['identity_reference'] ?? ''));
        $profile = DB::transaction(function () use ($user, $data, $files, $normalized) {
            $profile = IdentityProfile::updateOrCreate(['user_id' => $user->id], ['full_name' => $data['full_name'], 'date_of_birth' => $data['date_of_birth'] ?? null, 'identity_type' => $data['identity_type'], 'identity_reference' => $normalized ?: null, 'identity_reference_hash' => $normalized ? hash('sha256', $normalized) : null, 'verification_status' => 'pending', 'verification_method' => 'manual', 'verification_note' => $data['verification_note'] ?? null, 'verified_at' => null, 'rejection_reason' => null]);
            foreach ($files as $file) {/** @var UploadedFile $file */ IdentityEvidence::create(['identity_profile_id' => $profile->id, 'uploaded_by' => $user->id, 'original_name' => $file->getClientOriginalName(), 'stored_path' => $file->store('identity-evidence', 'local'), 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize()]);
            }SecurityEvent::create(['user_id' => $user->id, 'event_type' => 'identity_verification_requested', 'risk_level' => 'low']);

            return $profile;
        });
        $this->risk->assessUser($user->fresh());
        $this->notifications->sendIdentitySubmitted($user);

        return $profile;
    }

    public function approve(IdentityProfile $profile, User $admin): void
    {
        DB::transaction(fn () => $profile->update(['verification_status' => 'verified', 'verification_method' => 'manual', 'verified_at' => now(), 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'rejection_reason' => null]));
        SecurityEvent::create(['user_id' => $profile->user_id, 'event_type' => 'identity_verification_approved', 'risk_level' => 'low']);
        $this->notifications->sendIdentityApproved($profile->user);
    }

    public function reject(IdentityProfile $profile, User $admin, string $reason, ?string $internal): void
    {
        DB::transaction(fn () => $profile->update(['verification_status' => 'rejected', 'verified_at' => null, 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'rejection_reason' => $reason, 'internal_admin_note' => $internal]));
        SecurityEvent::create(['user_id' => $profile->user_id, 'event_type' => 'identity_verification_rejected', 'risk_level' => 'medium']);
        $this->notifications->sendIdentityRejected($profile->user);
    }
}
