<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Services\SpatialAddressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase10ProductionTest extends TestCase
{
    use RefreshDatabase;

    private function address(float $lat = -6.8, float $lon = 39.2): Address
    {
        return Address::create(['digital_address' => 'TZ-DAR-P10-A123', 'code_suffix' => 'A123', 'source_type' => 'map', 'latitude' => $lat, 'longitude' => $lon, 'latitude_key' => number_format($lat, 5, '.', ''), 'longitude_key' => number_format($lon, 5, '.', ''), 'status' => 'active', 'verified' => false, 'verification_status' => 'unverified']);
    }

    public function test_spatial_service_uses_sqlite_fallback_and_finds_nearby(): void
    {
        $a = $this->address();
        $service = app(SpatialAddressService::class);
        $this->assertFalse($service->usesPostgis());
        $this->assertSame($a->id, $service->findNearby(-6.80001, 39.20001)?->id);
        $this->assertCount(1, $service->findNearbyPublicAddresses(-6.8, 39.2, 100));
    }

    public function test_health_is_safe_and_request_id_is_generated(): void
    {
        $r = $this->get('/health')->assertOk()->assertJson(['status' => 'ok', 'database' => 'ok'])->assertHeader('X-Content-Type-Options', 'nosniff');
        $id = $r->headers->get('X-Request-ID');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);
        $this->assertStringNotContainsString((string) config('app.key'), $r->getContent());
    }

    public function test_safe_correlation_id_is_preserved_and_unsafe_one_replaced(): void
    {
        $this->withHeader('X-Request-ID', 'safe-request-123')->get('/')->assertHeader('X-Request-ID', 'safe-request-123');
        $r = $this->withHeader('X-Request-ID', "bad\r\nsecret")->get('/');
        $this->assertNotSame("bad\r\nsecret", $r->headers->get('X-Request-ID'));
    }

    public function test_production_check_detects_debug_insecure_url_and_log_sms(): void
    {
        config(['app.debug' => true, 'app.url' => 'http://localhost', 'sms.driver' => 'log', 'queue.default' => 'database', 'cache.default' => 'database']);
        $this->artisan('app:production-check')->expectsOutputToContain('[FAIL] APP_DEBUG')->expectsOutputToContain('[FAIL] APP_URL')->expectsOutputToContain('[FAIL] SMS')->assertFailed();
    }

    public function test_public_address_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/addresses/UNKNOWN');
        }$this->getJson('/api/addresses/UNKNOWN')->assertTooManyRequests();
    }

    public function test_public_lookup_contains_no_configuration_secrets(): void
    {
        $a = $this->address();
        config(['identity.drivers.nida.client_secret' => 'TOP-SECRET-NIDA', 'sms.drivers.beem.secret_key' => 'TOP-SECRET-SMS']);
        $body = $this->getJson('/api/addresses/'.$a->digital_address)->assertOk()->getContent();
        $this->assertStringNotContainsString('TOP-SECRET',$body);
        $this->assertStringNotContainsString('DB_PASSWORD',$body);
    }

    public function test_public_address_cache_invalidates_on_lifecycle_change(): void
    {
        $address = $this->address();
        $this->getJson('/api/addresses/'.$address->digital_address)->assertJsonPath('address.lifecycle_status', 'active');
        $address->update(['status' => 'archived']);
        $this->getJson('/api/addresses/'.$address->digital_address)->assertJsonPath('address.lifecycle_status', 'archived');
    }
}
