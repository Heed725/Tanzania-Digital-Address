<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\IdentityProfile;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\NidaIdentityProvider;
use App\Services\RiskAssessmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Phase9IdentityRiskTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'id@example.com', string $role = 'user'): User
    {
        $phone = '+2557'.str_pad((string) (abs(crc32($email)) % 100000000), 8, '0', STR_PAD_LEFT);

        return User::create(['name' => 'Identity User', 'email' => $email, 'password' => Hash::make('password123'), 'role' => $role, 'phone' => $phone, 'phone_verified_at' => now()]);
    }

    private function address(?User $u = null, string $code = 'TZ-DAR-ID-A123'): Address
    {
        return Address::create(['user_id' => $u?->id, 'digital_address' => $code, 'code_suffix' => substr($code, -4), 'source_type' => 'map', 'latitude' => -6.8, 'longitude' => 39.2, 'latitude_key' => '-6.80000', 'longitude_key' => '39.20000', 'status' => 'active', 'verified' => false, 'verification_status' => 'unverified']);
    }

    public function test_user_submits_encrypted_identity_with_private_evidence_and_no_raw_public_reference(): void
    {
        Bus::fake();
        Storage::fake('local');
        $u = $this->user();
        $raw = '19900101-12345-00001-23';
        $this->actingAs($u)->post(route('account.identity.store'), ['full_name' => 'Asha Salum', 'identity_type' => 'national_id', 'identity_reference' => $raw, 'verification_note' => 'Manual', 'evidence' => [UploadedFile::fake()->create('id.pdf', 20, 'application/pdf')]])->assertRedirect();
        $p = IdentityProfile::firstOrFail();
        $this->assertSame('pending', $p->verification_status);
        $this->assertNotSame($raw, $p->getRawOriginal('identity_reference'));
        $this->assertSame(hash('sha256', str_replace('-', '', $raw)), $p->identity_reference_hash);
        $e = $p->evidence()->first();
        $this->assertTrue(Storage::disk('local')->exists($e->stored_path));
        $this->get('/a/UNKNOWN')->assertDontSee($raw);
        $this->assertDatabaseHas('sms_messages', ['message_type' => 'identity_verification_submitted']);
    }

    public function test_identity_evidence_owner_and_admin_only(): void
    {
        Bus::fake();
        Storage::fake('local');
        $u = $this->user();
        $this->actingAs($u)->post(route('account.identity.store'), ['full_name' => 'Asha', 'identity_type' => 'other', 'evidence' => [UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg')]]);
        $p = IdentityProfile::first();
        $e = $p->evidence()->first();
        $this->actingAs($this->user('other@example.com'))->get(route('account.identity.evidence', [$p, $e]))->assertForbidden();
        $this->actingAs($u)->get(route('account.identity.evidence', [$p, $e]))->assertOk();
        $this->actingAs($this->user('admin@example.com', 'admin'))->get(route('account.identity.evidence', [$p, $e]))->assertOk();
    }

    public function test_admin_approves_and_rejects_manual_identity(): void
    {
        Bus::fake();
        $admin = $this->user('admin@example.com', 'admin');
        $u = $this->user();
        $p = IdentityProfile::create(['user_id' => $u->id, 'full_name' => 'Asha', 'identity_type' => 'other', 'verification_status' => 'pending', 'verification_method' => 'manual']);
        $this->actingAs($admin)->post(route('admin.identities.approve', $p))->assertRedirect();
        $this->assertSame('verified', $p->fresh()->verification_status);
        $this->assertNotNull($p->fresh()->verified_at);
        $v = $this->user('reject@example.com');
        $p2 = IdentityProfile::create(['user_id' => $v->id, 'full_name' => 'Reject', 'identity_type' => 'other', 'verification_status' => 'pending', 'verification_method' => 'manual']);
        $this->actingAs($admin)->post(route('admin.identities.reject', $p2), ['rejection_reason' => 'Taarifa hazitoshi', 'internal_admin_note' => 'Internal'])->assertRedirect();
        $this->assertSame('rejected', $p2->fresh()->verification_status);
        $this->assertSame('Taarifa hazitoshi', $p2->fresh()->rejection_reason);
    }

    public function test_nida_provider_has_no_fake_fallback_or_http(): void
    {
        $provider = new NidaIdentityProvider;
        $this->assertFalse($provider->isConfigured());
        $this->assertSame('nida', $provider->providerName());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NIDA identity provider is not configured.');
        $provider->verifyIdentity(['reference' => 'secret']);
    }

    public function test_normal_user_is_low_risk_and_duplicate_hash_is_explainable_high_risk(): void
    {
        $first = $this->user();
        $second = $this->user('second@example.com');
        $service = app(RiskAssessmentService::class);
        $this->assertSame('low', $service->assessUser($first)['risk_level']);
        $hash = hash('sha256', 'SAME');
        IdentityProfile::create(['user_id' => $first->id, 'full_name' => 'One', 'identity_type' => 'other', 'identity_reference_hash' => $hash]);
        IdentityProfile::create(['user_id' => $second->id, 'full_name' => 'Two', 'identity_type' => 'other', 'identity_reference_hash' => $hash]);
        $risk = $service->assessUser($second->fresh());
        $this->assertSame('high', $risk['risk_level']);
        $this->assertContains('multiple_accounts_same_identity_reference', $risk['risk_flags']);
        $this->assertStringNotContainsString('password', json_encode($risk));
        $this->assertStringNotContainsString('OTP', json_encode($risk));
        $this->assertDatabaseHas('security_events', ['user_id' => $second->id, 'event_type' => 'identity_duplicate_detected']);
    }

    public function test_claim_and_otp_security_signals_raise_explainable_risk(): void
    {
        $u = $this->user();
        for ($i = 0; $i < 6; $i++) {
            SecurityEvent::create(['user_id' => $u->id, 'event_type' => 'address_claim_failed', 'risk_level' => 'low']);
        }$risk = app(RiskAssessmentService::class)->assessUser($u);
        $this->assertContains('rapid_claim_attempts', $risk['risk_flags']);
        $this->assertContains($risk['risk_level'], ['medium', 'high']);
    }

    public function test_admin_risk_access_and_suspend_unsuspend_blocks_sensitive_actions(): void
    {
        Bus::fake();
        $u = $this->user();
        $admin = $this->user('admin@example.com', 'admin');
        $address = $this->address();
        $this->actingAs($u)->get(route('admin.risk.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.risk.index'))->assertOk();
        $this->actingAs($u)->post(route('admin.risk.suspend', $u), ['reason' => 'No'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.risk.suspend', $u), ['reason' => 'Ukaguzi wa ziada'])->assertRedirect();
        $this->assertTrue($u->fresh()->isSuspended());
        $this->actingAs($u)->post(route('addresses.claim', $address))->assertForbidden();
        $owned = $this->address($u, 'TZ-DAR-ID-B234');
        $this->actingAs($u)->post(route('corrections.store', $owned), ['correction_type' => 'road', 'requested_value' => 'B', 'reason' => 'X'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.risk.unsuspend', $u))->assertRedirect();
        $this->assertFalse($u->fresh()->isSuspended());
    }

    public function test_public_address_api_never_exposes_identity_or_risk(): void
    {
        $u = $this->user();
        $a = $this->address($u);
        IdentityProfile::create(['user_id' => $u->id, 'full_name' => 'Private', 'identity_type' => 'national_id', 'identity_reference' => 'SECRET1234', 'identity_reference_hash' => hash('sha256', 'SECRET1234'), 'verification_status' => 'verified']);
        $response = $this->getJson('/api/addresses/'.$a->digital_address)->assertOk();
        $body = $response->getContent();
        $this->assertStringNotContainsString('SECRET1234',$body);
        $this->assertStringNotContainsString('identity',$body);
        $this->assertStringNotContainsString('risk_level',$body);
    }
}
