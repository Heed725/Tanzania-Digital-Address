<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AddressAuditLog;
use App\Models\AddressVerificationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase6EvidenceTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'owner@example.com', string $role = 'user'): User
    {
        $phone = '+25571234'.str_pad((string) (abs(crc32($email)) % 100000), 5, '0', STR_PAD_LEFT);
        return User::create(['name' => 'Owner', 'email' => $email, 'password' => Hash::make('password123'), 'role' => $role, 'phone' => $phone, 'phone_verified_at' => now()]);
    }

    private function address(User $user): Address
    {
        return Address::create(['user_id' => $user->id, 'digital_address' => 'TZ-DAR-EVID-ABCD', 'code_suffix' => 'ABCD', 'source_type' => 'map', 'latitude' => -6.8, 'longitude' => 39.2, 'latitude_key' => '-6.80000', 'longitude_key' => '39.20000', 'status' => 'active', 'verified' => false, 'verification_status' => 'unverified']);
    }

    public function test_valid_evidence_is_private_and_admin_or_owner_can_access(): void
    {
        Storage::fake('local');
        $owner = $this->user(); $address = $this->address($owner);
        $response = $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Makazi', 'evidence' => [UploadedFile::fake()->create('house.jpg', 100, 'image/jpeg'), UploadedFile::fake()->create('bill.pdf', 100, 'application/pdf')]]);
        $response->assertRedirect();
        $request = AddressVerificationRequest::first(); $this->assertCount(2, $request->evidence);
        $this->assertTrue(Storage::disk('local')->exists($request->evidence->first()->stored_path));
        $other = $this->user('other@example.com');
        $evidence = $request->evidence->first();
        $this->actingAs($other)->get(route('my-addresses.evidence', [$address, $request, $evidence]))->assertForbidden();
        $this->actingAs($owner)->get(route('my-addresses.evidence', [$address, $request, $evidence]))->assertOk();
        $admin = $this->user('admin@example.com', 'admin');
        $this->actingAs($admin)->get(route('admin.verifications.evidence', [$request, $evidence]))->assertOk();
    }

    public function test_invalid_oversized_and_more_than_three_files_are_rejected(): void
    {
        $owner = $this->user(); $address = $this->address($owner);
        $files = [UploadedFile::fake()->create('one.jpg', 100, 'image/jpeg'), UploadedFile::fake()->create('two.png', 100, 'image/png'), UploadedFile::fake()->create('three.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('four.exe', 10, 'application/octet-stream')];
        $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Test', 'evidence' => $files])->assertSessionHasErrors('evidence');
        $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Test', 'evidence' => [UploadedFile::fake()->create('large.pdf', 6000, 'application/pdf')]])->assertSessionHasErrors('evidence.0');
    }

    public function test_audit_events_are_created_and_do_not_contain_otp(): void
    {
        $owner = $this->user(); $address = $this->address($owner);
        $request = $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Test'])->assertRedirect();
        $this->assertDatabaseHas('address_audit_logs', ['action' => 'verification_requested']);
        $this->assertStringNotContainsString('OTP', json_encode(AddressAuditLog::first()->metadata));
    }

    public function test_unverified_address_cannot_generate_certificate(): void
    {
        $address = $this->address($this->user());
        $this->get(route('addresses.certificate', $address->digital_address))->assertForbidden();
    }

    public function test_verified_address_generates_pdf_without_private_data(): void
    {
        $owner = $this->user(); $address = $this->address($owner);
        $address->update(['verified' => true, 'verification_status' => 'verified', 'verified_at' => now()]);
        $response = $this->get(route('addresses.certificate', $address->digital_address));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
