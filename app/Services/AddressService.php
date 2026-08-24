<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\AddressAuditLog;

class AddressService
{
    private const CHARACTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const DUPLICATE_METERS = 10;

    public function register(array $data, ?User $owner = null): array
    {
        return DB::transaction(function () use ($data, $owner) {
            $existing = $this->findNearbyAddress((float) $data['latitude'], (float) $data['longitude']);
            if ($existing) {
                return ['address' => $existing, 'existing' => true];
            }

            for ($attempt = 0; $attempt < 10; $attempt++) {
                $suffix = $this->generateUniqueSuffix();
                $digitalAddress = $this->buildDigitalAddress($suffix, $data['district'] ?? null);
                if (!Address::where('digital_address', $digitalAddress)->exists()) {
                    $address = Address::create([
                        ...$data,
                        'user_id' => $owner?->id,
                        'digital_address' => $digitalAddress,
                        'code_suffix' => $suffix,
                        'latitude_key' => number_format((float) $data['latitude'], 5, '.', ''),
                        'longitude_key' => number_format((float) $data['longitude'], 5, '.', ''),
                        'status' => 'active',
                        'verified' => false,
                    ]);
                    AddressAuditLog::create(['address_id' => $address->id, 'user_id' => $owner?->id, 'action' => 'address_registered']);
                    return ['address' => $address, 'existing' => false];
                }
            }

            throw new \RuntimeException('Unable to generate a unique address.');
        });
    }

    public function findNearbyAddress(float $latitude, float $longitude, ?int $excludeAddressId = null): ?Address
    {
        if (DB::getDriverName() === 'pgsql' && config('database.postgis_enabled', true)) {
            return Address::where('status', 'active')
                ->when($excludeAddressId, fn ($query) => $query->whereKeyNot($excludeAddressId))
                ->whereRaw(
                    'ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                    [$longitude, $latitude, self::DUPLICATE_METERS]
                )->first();
        }

        $latDelta = self::DUPLICATE_METERS / 111320;
        $lonDelta = self::DUPLICATE_METERS / max(111320 * cos(deg2rad($latitude)), 1);
        $candidates = Address::where('status', 'active')
            ->when($excludeAddressId, fn ($query) => $query->whereKeyNot($excludeAddressId))
            ->whereBetween('latitude', [$latitude - $latDelta, $latitude + $latDelta])
            ->whereBetween('longitude', [$longitude - $lonDelta, $longitude + $lonDelta])
            ->get();

        return $candidates->first(fn (Address $address) => $this->calculateDistanceMeters(
            $latitude, $longitude, $address->latitude, $address->longitude
        ) <= self::DUPLICATE_METERS);
    }

    public function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function buildDigitalAddress(string $suffix, ?string $district): string
    {
        $prefixes = ['kinondoni' => 'KIN', 'ilala' => 'ILA', 'temeke' => 'TEM', 'ubungo' => 'UBG', 'kigamboni' => 'KIG'];
        $districtName = Str::lower((string) $district);
        foreach ($prefixes as $name => $prefix) {
            if (Str::contains($districtName, $name)) return "TZ-DAR-{$prefix}-{$suffix}";
        }
        return "TZ-DAR-{$suffix}";
    }

    private function generateUniqueSuffix(): string
    {
        $suffix = '';
        for ($index = 0; $index < 4; $index++) {
            $suffix .= self::CHARACTERS[random_int(0, strlen(self::CHARACTERS) - 1)];
        }
        return $suffix;
    }
}
