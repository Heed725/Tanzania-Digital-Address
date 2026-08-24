<?php

namespace Tests\Staging;

use App\Jobs\StagingProbeJob;
use App\Models\Address;
use App\Services\AddressService;
use App\Services\SpatialAddressService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PostgresStagingIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! filter_var(env('RUN_POSTGRES_STAGING_TESTS', false), FILTER_VALIDATE_BOOL)) {
            $this->markTestSkipped('Set RUN_POSTGRES_STAGING_TESTS=true to run staging integration tests.');
        }

        if (DB::getDriverName() !== 'pgsql') {
            $this->fail('PostgreSQL staging tests must not run against SQLite.');
        }
    }

    public function test_postgis_registration_duplicate_detection_and_cache_invalidation(): void
    {
        $service = app(AddressService::class);
        $result = $service->register([
            'source_type' => 'map',
            'latitude' => -6.792354,
            'longitude' => 39.208328,
            'region' => 'Dar es Salaam',
            'district' => 'Kinondoni',
            'display_name' => 'Synthetic staging probe',
        ]);
        $address = $result['address'];

        try {
            $this->assertFalse($result['existing']);
            $this->assertTrue(app(SpatialAddressService::class)->usesPostgis());
            $this->assertSame(1, (int) DB::scalar('SELECT COUNT(*) FROM addresses WHERE id = ? AND location IS NOT NULL', [$address->id]));
            $this->assertTrue((bool) DB::scalar('SELECT ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, 10) FROM addresses WHERE id = ?', [39.208328, -6.792354, $address->id]));
            $this->assertSame($address->id, app(SpatialAddressService::class)->findNearby(-6.792354, 39.208328)?->id);

            $duplicate = $service->register([
                'source_type' => 'map',
                'latitude' => -6.792354,
                'longitude' => 39.208329,
                'region' => 'Dar es Salaam',
                'district' => 'Kinondoni',
            ]);
            $this->assertTrue($duplicate['existing']);
            $this->assertSame($address->id, $duplicate['address']->id);

            Cache::put('staging_cache_probe', 'readable', 60);
            $this->assertSame('readable', Cache::get('staging_cache_probe'));
            $publicKey = 'public_address:'.strtolower($address->digital_address);
            Cache::put($publicKey, ['stale' => true], 60);
            $address->update(['label' => 'Cache invalidation probe']);
            $this->assertFalse(Cache::has($publicKey));
        } finally {
            Cache::forget('staging_cache_probe');
            $address->auditLogs()->delete();
            $address->delete();
        }
    }

    public function test_redis_queue_accepts_safe_staging_probe(): void
    {
        if (filter_var(env('ASSERT_STAGING_QUEUE_PROCESSED', false), FILTER_VALIDATE_BOOL)) {
            $this->assertSame('processed', Cache::get('staging_queue_probe'));
            $this->assertSame(0, Queue::size());
            $this->assertSame(0, DB::table('failed_jobs')->count());
            Cache::forget('staging_queue_probe');

            return;
        }

        Cache::forget('staging_queue_probe');
        StagingProbeJob::dispatch('processed');

        $this->assertGreaterThan(0, Queue::size());
    }
}
