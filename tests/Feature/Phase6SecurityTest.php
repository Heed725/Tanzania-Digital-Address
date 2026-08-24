<?php

namespace Tests\Feature;

use App\Contracts\SmsProviderInterface;
use App\Models\Address;
use App\Models\AddressVerificationRequest;
use App\Models\User;
use App\Services\ProductionSmsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Phase6SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email, string $role = 'user'): User
    {
        return User::create(['name' => 'Test', 'email' => $email, 'password' => Hash::make('password123'), 'role' => $role, 'phone' => '+2557'.str_pad((string) (abs(crc32($email)) % 100000000), 8, '0', STR_PAD_LEFT), 'phone_verified_at' => now()]);
    }

    private function address(User $owner, string $suffix = 'SAFE'): Address
    {
        return Address::create(['user_id' => $owner->id, 'digital_address' => 'TZ-DAR-'.$suffix, 'code_suffix' => substr($suffix, 0, 4), 'source_type' => 'map', 'latitude' => -6.8, 'longitude' => 39.2, 'latitude_key' => '-6.80000', 'longitude_key' => '39.20000', 'status' => 'active', 'verified' => false, 'verification_status' => 'unverified']);
    }

    public function test_jpg_png_and_pdf_mime_types_are_accepted(): void
    {
        Storage::fake('local');
        foreach ([['jpg', 'image/jpeg'], ['png', 'image/png'], ['pdf', 'application/pdf']] as $index => [$extension, $mime]) {
            $owner = $this->user("owner{$index}@example.com");
            $address = $this->address($owner, "T{$index}OK");
            $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Ushahidi', 'evidence' => [UploadedFile::fake()->create("evidence.{$extension}", 20, $mime)]])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('verification_evidence', ['mime_type' => $mime]);
        }
    }

    public function test_executable_and_guest_evidence_access_are_rejected(): void
    {
        Storage::fake('local');
        $owner = $this->user('owner@example.com');
        $address = $this->address($owner);
        $this->actingAs($owner)->post(route('verification.store', $address), ['request_note' => 'Test', 'evidence' => [UploadedFile::fake()->create('payload.exe', 10, 'application/x-msdownload')]])->assertSessionHasErrors('evidence.0');
        $request = AddressVerificationRequest::create(['address_id' => $address->id, 'user_id' => $owner->id, 'status' => 'pending', 'request_note' => 'Test', 'submitted_at' => now()]);
        $evidence = $request->evidence()->create(['uploaded_by' => $owner->id, 'original_name' => 'safe.pdf', 'stored_path' => 'verification-evidence/safe.pdf', 'mime_type' => 'application/pdf', 'file_size' => 4]);
        Storage::disk('local')->put($evidence->stored_path, '%PDF');
        auth()->logout();
        $this->get(route('my-addresses.evidence', [$address, $request, $evidence]))->assertRedirect(route('login'));
    }

    public function test_security_headers_preserve_same_origin_geolocation(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')->assertHeader('Permissions-Policy', 'geolocation=(self)');
    }

    public function test_production_sms_driver_fails_closed_without_logging_fallback(): void
    {
        config(['sms.driver' => 'production']);
        $provider = app(SmsProviderInterface::class);
        $this->assertInstanceOf(ProductionSmsProvider::class, $provider);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Production SMS provider has not been configured.');
        $provider->sendOtp('+255712345678', '123456');
    }

    public function test_certificate_view_qr_targets_current_public_address_url(): void
    {
        $owner = $this->user('cert@example.com');
        $address = $this->address($owner, 'CERT');
        $publicUrl = url('/a/'.$address->digital_address);
        $html = view('addresses.certificate', ['address' => $address, 'publicUrl' => $publicUrl, 'qrDataUri' => 'data:image/svg+xml;base64,PHN2Zy8+'])->render();
        $this->assertStringContainsString($publicUrl, $html);
        $this->assertStringNotContainsString($owner->email, $html);
        $this->assertStringNotContainsString($owner->phone, $html);
    }
}
