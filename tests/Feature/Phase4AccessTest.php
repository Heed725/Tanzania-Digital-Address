<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AddressVerificationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase4AccessTest extends TestCase
{
    use RefreshDatabase;

    private function address(array $values = []): Address
    {
        return Address::create(array_merge([
            'digital_address' => 'TZ-DAR-TEST-ABCD', 'code_suffix' => 'ABCD', 'source_type' => 'map',
            'latitude' => -6.8, 'longitude' => 39.2, 'latitude_key' => '-6.80000', 'longitude_key' => '39.20000',
            'status' => 'active', 'verified' => false, 'verification_status' => 'unverified',
        ], $values));
    }

    private function user(string $email = 'user@example.com', string $role = 'user'): User
    {
        return User::create(['name' => 'Test User', 'email' => $email, 'password' => Hash::make('password123'), 'role' => $role]);
    }

    private function verifiedUser(string $email = 'verified@example.com'): User
    {
        return User::create(['name' => 'Verified User', 'email' => $email, 'password' => Hash::make('password123'), 'role' => 'user', 'phone' => '+255712345678', 'phone_verified_at' => now()]);
    }

    public function test_user_can_register_and_login(): void
    {
        $this->post('/register', ['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['email' => 'asha@example.com', 'password' => 'password123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_guest_cannot_register_address(): void
    {
        $this->postJson('/api/addresses', ['latitude' => -6.8, 'longitude' => 39.2, 'source_type' => 'map'])->assertUnauthorized();
    }

    public function test_logged_in_user_owns_new_address_but_duplicate_does_not_transfer(): void
    {
        $firstUser = $this->user();
        $first = $this->actingAs($firstUser)->postJson('/api/addresses', ['latitude' => -6.8, 'longitude' => 39.2, 'source_type' => 'map']);
        $second = $this->user('other@example.com');
        $duplicate = $this->actingAs($second)->postJson('/api/addresses', ['latitude' => -6.80001, 'longitude' => 39.20001, 'source_type' => 'map']);
        $this->assertSame($first->json('address.digital_address'), $duplicate->json('address.digital_address'));
        $this->assertSame($firstUser->id, Address::first()->user_id);
    }

    public function test_user_can_claim_unclaimed_but_not_owned_address(): void
    {
        $address = $this->address(['digital_address' => 'TZ-DAR-UNCL-A123']);
        $user = $this->verifiedUser();
        $this->actingAs($user)->post(route('addresses.claim', $address))->assertRedirect()->assertSessionHas('success');
        $this->assertSame($user->id, $address->fresh()->user_id);
        $other = $this->user('other@example.com');
        $this->actingAs($other)->post(route('addresses.claim', $address))->assertForbidden();
    }

    public function test_user_cannot_manage_another_address(): void
    {
        $owner = $this->verifiedUser();
        $address = $this->address(['user_id' => $owner->id]);
        $this->actingAs($this->user('other@example.com'))->get(route('my-addresses.show', $address))->assertForbidden();
    }

    public function test_owner_can_submit_one_pending_verification_request(): void
    {
        $owner = $this->verifiedUser();
        $address = $this->address(['user_id' => $owner->id]);
        $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Makazi yangu ya kudumu.'])->assertRedirect();
        $this->assertSame('pending', $address->fresh()->verification_status);
        $this->assertDatabaseCount('address_verification_requests', 1);
        $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Tena.'])->assertStatus(422);
    }

    public function test_non_owner_cannot_submit_verification(): void
    {
        $owner = $this->user();
        $address = $this->address(['user_id' => $owner->id]);
        $this->actingAs($this->user('other@example.com'))->post(route('verification.store', $address), ['request_note' => 'Nope'])->assertForbidden();
    }

    public function test_normal_user_cannot_access_admin_but_admin_can_approve_and_reject(): void
    {
        $this->actingAs($this->user())->get(route('admin.dashboard'))->assertForbidden();
        $admin = $this->user('admin@example.com', 'admin');
        $owner = $this->user('owner@example.com');
        $address = $this->address(['user_id' => $owner->id]);
        $request = AddressVerificationRequest::create(['address_id' => $address->id, 'user_id' => $owner->id, 'status' => 'pending', 'request_note' => 'Proof', 'submitted_at' => now()]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->post(route('admin.verifications.approve', $request))->assertRedirect();
        $this->assertSame('verified', $address->fresh()->verification_status);
        $this->assertTrue($address->fresh()->verified);
        $address2 = $this->address(['digital_address' => 'TZ-DAR-TEST-EFGH', 'user_id' => $owner->id]);
        $request2 = AddressVerificationRequest::create(['address_id' => $address2->id, 'user_id' => $owner->id, 'status' => 'pending', 'request_note' => 'Proof', 'submitted_at' => now()]);
        $this->actingAs($admin)->post(route('admin.verifications.reject', $request2), ['admin_note' => 'Taarifa hazitoshi.'])->assertRedirect();
        $this->assertSame('rejected', $address2->fresh()->verification_status);
        $this->assertFalse($address2->fresh()->verified);
        $this->assertSame(2, AddressVerificationRequest::count());
    }

    public function test_public_address_response_does_not_expose_owner_email(): void
    {
        $address = $this->address(['user_id' => $this->user()->id]);
        $this->getJson('/api/addresses/'.$address->digital_address)->assertOk()->assertJsonMissingPath('address.owner')->assertJsonMissingPath('address.email');
    }
}
