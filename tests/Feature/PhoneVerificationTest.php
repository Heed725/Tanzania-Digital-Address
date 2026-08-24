<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\PhoneVerificationCode;
use App\Models\User;
use App\Services\PhoneNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'phone@example.com'): User
    {
        return User::create(['name' => 'Phone User', 'email' => $email, 'password' => Hash::make('password123'), 'role' => 'user']);
    }

    private function address(User $owner = null, string $digitalAddress = 'TZ-DAR-PHONE-ABCD'): Address
    {
        return Address::create([
            'user_id' => $owner?->id, 'digital_address' => $digitalAddress, 'code_suffix' => substr($digitalAddress, -4), 'source_type' => 'map',
            'latitude' => -6.8, 'longitude' => 39.2, 'latitude_key' => '-6.80000', 'longitude_key' => '39.20000',
            'status' => 'active', 'verified' => false, 'verification_status' => 'unverified',
        ]);
    }

    public function test_tanzania_phone_normalization_and_invalid_rejection(): void
    {
        $service = app(PhoneNumberService::class);
        $this->assertSame('+255712345678', $service->normalizeTanzaniaPhone('0712 345 678'));
        $this->assertSame('+255712345678', $service->normalizeTanzaniaPhone('255712345678'));
        $this->assertSame('+255712345678', $service->normalizeTanzaniaPhone('+255712345678'));
        $this->expectException(\InvalidArgumentException::class);
        $service->normalizeTanzaniaPhone('0512345678');
    }

    public function test_duplicate_phone_is_rejected_on_registration(): void
    {
        $this->post('/register', ['name' => 'One', 'email' => 'one@example.com', 'phone' => '0712345678', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect('/');
        $this->post('/logout');
        $this->post('/register', ['name' => 'Two', 'email' => 'two@example.com', 'phone' => '+255712345678', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertSessionHasErrors('phone');
    }

    public function test_otp_is_hashed_and_correct_code_verifies_phone(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post(route('account.phone.update'), ['phone' => '0712345678'])->assertRedirect();
        $this->actingAs($user)->post(route('account.phone.send-otp'), ['phone' => '0712345678'])->assertRedirect();
        $record = PhoneVerificationCode::latest()->first();
        $this->assertNotSame('123456', $record->code_hash);
        $record->update(['code_hash' => Hash::make('123456')]);
        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => '123456'])->assertRedirect();
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertNotNull($record->fresh()->used_at);
    }

    public function test_incorrect_expired_used_and_excessive_otp_attempts_are_blocked(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post(route('account.phone.send-otp'), ['phone' => '0712345678']);
        $record = PhoneVerificationCode::latest()->first();
        $record->update(['code_hash' => Hash::make('123456'), 'expires_at' => now()->subMinute()]);
        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
        $record->update(['expires_at' => now()->addMinute(), 'attempts' => 0, 'used_at' => null]);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)->post(route('account.phone.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->assertNotNull($record->fresh()->used_at);
        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
    }

    public function test_otp_resend_is_protected(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post(route('account.phone.send-otp'), ['phone' => '0712345678'])->assertRedirect();
        $this->actingAs($user)->post(route('account.phone.send-otp'), ['phone' => '0712345678'])->assertSessionHasErrors('phone');
    }

    public function test_changing_phone_clears_previous_verification(): void
    {
        $user = User::create(['name' => 'Verified', 'email' => 'change@example.com', 'password' => Hash::make('password123'), 'role' => 'user', 'phone' => '+255712345678', 'phone_verified_at' => now()]);
        $this->actingAs($user)->post(route('account.phone.update'), ['phone' => '0787654321'])->assertRedirect();
        $this->assertSame('+255787654321', $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_unverified_user_cannot_claim_or_request_address_verification(): void
    {
        $user = $this->user();
        $address = $this->address();
        $this->actingAs($user)->post(route('addresses.claim', $address))->assertRedirect()->assertSessionHas('error');
        $owned = $this->address($user, 'TZ-DAR-PHONE-EFGH');
        $this->actingAs($user)->post(route('verification.store', $owned), ['request_note' => 'Note'])->assertRedirect()->assertSessionHas('error');
    }
}
