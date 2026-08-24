<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SpatialAddressService
{
    public function __construct(private readonly AddressService $fallback) {}

    public function usesPostgis(): bool
    {
        return DB::getDriverName() === 'pgsql' && config('database.postgis_enabled', true);
    }

    public function findNearby(float $latitude, float $longitude, float $radius = 10, ?int $excludeId = null): ?Address
    {
        if (! $this->usesPostgis()) {
            return $this->fallback->findNearbyAddress($latitude, $longitude, $excludeId);
        }

return Address::where('status', 'active')->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))->whereRaw('ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)', [$longitude, $latitude, $radius])->first();
    }

    public function findNearbyPublicAddresses(float $latitude, float $longitude, float $radius = 100, int $limit = 20): Collection
    {
        if ($this->usesPostgis()) {
            $rows = Address::where('status', 'active')->whereRaw('ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)', [$longitude, $latitude, $radius])->limit(min($limit, 50))->get();
        } else {
            $rows = Address::where('status', 'active')->whereBetween('latitude', [$latitude - $radius / 111320, $latitude + $radius / 111320])->whereBetween('longitude', [$longitude - $radius / 111320, $longitude + $radius / 111320])->limit(min($limit * 3, 150))->get()->filter(fn ($a) => $this->fallback->calculateDistanceMeters($latitude, $longitude, $a->latitude, $a->longitude) <= $radius)->take($limit);

            return $rows->values();
        }

return $rows;
    }
}
