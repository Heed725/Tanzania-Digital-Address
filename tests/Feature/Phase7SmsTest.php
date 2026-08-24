<?php

namespace Tests\Feature;

use App\Contracts\SmsProviderInterface;
use App\Data\SmsSendResult;
use App\Jobs\SendSmsJob;
use App\Models\Address;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\AddressNotificationService;
use App\Services\BeemSmsProvider;
use App\Services\DevelopmentSmsProvider;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class Phase7SmsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'sms@example.com', string $role = 'user'): User
    {
        $phone = '+2557'.str_pad((string) (abs(crc32($email)) % 100000000), 8, '0', STR_PAD_LEFT);
        return User::create(['name' => 'SMS User', 'email' => $email, 'password' => Hash::make('password123'), 'role' => $role, 'phone' => $phone, 'phone_verified_at' => now()]);
    }

    private function address(User $owner): Address
    {
        return Address::create(['user_id' => $owner->id, 'digital_address' => 'TZ-DAR-SMS-A123', 'code_suffix' => 'A123', 'source_type' => 'map', 'latitude' => -6.8, 'longitude' => 39.2, 'latitude_key' => '-6.80000', 'longitude_key' => '39.20000', 'status' => 'active', 'verified' => false, 'verification_status' => 'unverified']);
    }

    public function test_sms_service_uses_local_driver_and_records_sent_without_message_body(): void
    {
        Log::spy();
        $record = app(SmsService::class)->send('+255712345678', 'Namba 654321', 'phone_verification_otp', $this->user());
        $this->assertSame('sent', $record->status);
        $this->assertSame('log', $record->provider);
        $this->assertSame(1, $record->attempts);
        $this->assertArrayNotHasKey('message', $record->getAttributes());
        $this->assertStringNotContainsString('654321', json_encode($record->getAttributes()));
        Log::shouldHaveReceived('info')->once()->withArgs(fn ($message) => str_starts_with($message, '[DEV OTP]'));
    }

    public function test_log_driver_refuses_production_environment(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        (new DevelopmentSmsProvider())->send('+255712345678', 'secret', 'phone_verification_otp');
    }

    public function test_beem_missing_configuration_fails_closed(): void
    {
        config(['sms.drivers.beem' => ['api_key' => null, 'secret_key' => null, 'sender_id' => null, 'base_url' => null]]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Beem SMS provider has not been configured.');
        (new BeemSmsProvider())->send('+255712345678', 'Test', 'address_verification_submitted');
    }

    public function test_provider_failure_is_recorded_with_safe_error(): void
    {
        $provider = new class implements SmsProviderInterface {
            public function send(string $phone, string $message, string $messageType): SmsSendResult { throw new RuntimeException('Authorization: super-secret-value'); }
        };
        $this->app->instance(SmsProviderInterface::class, $provider);
        try { $this->app->make(SmsService::class)->send('+255712345678', 'Test', 'address_verification_submitted'); } catch (RuntimeException) {}
        $record = SmsMessage::firstOrFail();
        $this->assertSame('failed', $record->status);
        $this->assertSame('SMS provider delivery failed.', $record->last_error);
        $this->assertStringNotContainsString('super-secret-value', $record->last_error);
    }

    public function test_non_otp_job_has_bounded_retries_and_backoff(): void
    {
        $job = new SendSmsJob(1, 'Safe notification');
        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 300], $job->backoff());
    }

    public function test_verification_notifications_create_queued_records_and_jobs(): void
    {
        Bus::fake();
        $address = $this->address($this->user());
        $service = app(AddressNotificationService::class);
        $service->sendVerificationSubmitted($address);
        $service->sendVerificationApproved($address);
        $service->sendVerificationRejected($address);
        $this->assertDatabaseHas('sms_messages', ['message_type' => 'address_verification_submitted', 'status' => 'queued']);
        $this->assertDatabaseHas('sms_messages', ['message_type' => 'address_verification_approved', 'status' => 'queued']);
        $this->assertDatabaseHas('sms_messages', ['message_type' => 'address_verification_rejected', 'status' => 'queued']);
        Bus::assertDispatchedTimes(SendSmsJob::class, 3);
    }

    public function test_sms_admin_pages_are_protected_and_mask_phone_without_secrets(): void
    {
        $record = SmsMessage::create(['phone' => '+255712345678', 'message_type' => 'phone_verification_otp', 'provider' => 'beem', 'status' => 'sent']);
        $this->get(route('admin.sms.index'))->assertRedirect(route('login'));
        $this->actingAs($this->user('normal@example.com'))->get(route('admin.sms.index'))->assertForbidden();
        config(['sms.drivers.beem.api_key' => 'DO-NOT-RENDER-KEY']);
        $response = $this->actingAs($this->user('admin@example.com', 'admin'))->get(route('admin.sms.index'));
        $response->assertOk()->assertSee('+2557****678')->assertDontSee('+255712345678')->assertDontSee('DO-NOT-RENDER-KEY');
        $this->get(route('admin.sms.show', $record))->assertOk()->assertDontSee('DO-NOT-RENDER-KEY');
    }

    public function test_otp_job_is_not_queued_and_homepage_regression_passes(): void
    {
        Bus::fake();
        app(SmsService::class)->send('+255712345678', 'OTP 123456', 'phone_verification_otp', $this->user());
        Bus::assertNotDispatched(SendSmsJob::class);
        $this->get('/')->assertOk();
    }
}
