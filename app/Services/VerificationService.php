<?php

namespace App\Services;

use App\Models\Address;
use App\Models\AddressVerificationRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use App\Models\AddressAuditLog;
use App\Models\VerificationEvidence;

class VerificationService
{
    public function __construct(private readonly AddressNotificationService $notifications) {}

    public function submitRequest(Address $address, int $userId, ?string $note, array $files = []): AddressVerificationRequest
    {
        $verificationRequest = DB::transaction(function () use ($address, $userId, $note, $files) {
            $locked = Address::whereKey($address->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->user_id === $userId, 403);
            abort_unless($locked->status === 'active', 422, 'Anwani hii si hai kwa uthibitisho mpya.');
            abort_if($locked->verification_status === 'verified', 422, 'Anwani hii tayari imethibitishwa.');
            abort_if($locked->verificationRequests()->where('status', 'pending')->exists(), 422, 'Uthibitisho huu tayari unasubiri.');

            $locked->update(['verification_status' => 'pending', 'verified' => false]);
            $verificationRequest = AddressVerificationRequest::create([
                'address_id' => $locked->id,
                'user_id' => $userId,
                'status' => 'pending',
                'request_note' => $note,
                'submitted_at' => now(),
            ]);
            foreach ($files as $file) {
                /** @var UploadedFile $file */
                VerificationEvidence::create([
                    'verification_request_id' => $verificationRequest->id,
                    'uploaded_by' => $userId,
                    'original_name' => $file->getClientOriginalName(),
                    'stored_path' => $file->store('verification-evidence', 'local'),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
            AddressAuditLog::create(['address_id' => $locked->id, 'user_id' => $userId, 'action' => 'verification_requested', 'metadata' => ['verification_request_id' => $verificationRequest->id]]);
            return $verificationRequest;
        });
        $this->notifications->sendVerificationSubmitted($verificationRequest->address()->with('owner')->firstOrFail());
        return $verificationRequest;
    }

    public function approve(AddressVerificationRequest $request, int $adminId, ?string $note = null): void
    {
        $address = DB::transaction(function () use ($request, $adminId, $note) {
            $locked = AddressVerificationRequest::with('address')->lockForUpdate()->findOrFail($request->id);
            abort_if($locked->status !== 'pending', 422, 'Ombi hili limeshakaguliwa.');
            $locked->update(['status' => 'approved', 'reviewed_by' => $adminId, 'admin_note' => $note, 'reviewed_at' => now()]);
            $locked->address->update(['verification_status' => 'verified', 'verified' => true, 'verified_at' => now()]);
            AddressAuditLog::create(['address_id' => $locked->address->id, 'user_id' => $adminId, 'action' => 'verification_approved', 'metadata' => ['verification_request_id' => $locked->id]]);
            return $locked->address;
        });
        $this->notifications->sendVerificationApproved($address->load('owner'));
    }

    public function reject(AddressVerificationRequest $request, int $adminId, string $note): void
    {
        $address = DB::transaction(function () use ($request, $adminId, $note) {
            $locked = AddressVerificationRequest::with('address')->lockForUpdate()->findOrFail($request->id);
            abort_if($locked->status !== 'pending', 422, 'Ombi hili limeshakaguliwa.');
            $locked->update(['status' => 'rejected', 'reviewed_by' => $adminId, 'admin_note' => $note, 'reviewed_at' => now()]);
            $locked->address->update(['verification_status' => 'rejected', 'verified' => false, 'verified_at' => null]);
            AddressAuditLog::create(['address_id' => $locked->address->id, 'user_id' => $adminId, 'action' => 'verification_rejected', 'metadata' => ['verification_request_id' => $locked->id]]);
            return $locked->address;
        });
        $this->notifications->sendVerificationRejected($address->load('owner'));
    }
}
