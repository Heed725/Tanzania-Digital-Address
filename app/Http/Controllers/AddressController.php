<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addressService) {}

    public function store(Request $request): JsonResponse
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Ingia au jisajili ili kuhifadhi anwani hii.'], 401);
        }
        app(\App\Services\SensitiveActionService::class)->ensureAllowed($request->user());
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'source_type' => ['required', 'in:map,gps,search'],
            'region' => ['nullable', 'string', 'max:160'],
            'district' => ['nullable', 'string', 'max:160'],
            'ward' => ['nullable', 'string', 'max:160'],
            'neighbourhood' => ['nullable', 'string', 'max:160'],
            'road' => ['nullable', 'string', 'max:200'],
            'postcode' => ['nullable', 'string', 'max:32'],
            'display_name' => ['nullable', 'string', 'max:1000'],
            'gps_accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'address_type' => ['nullable', 'in:residential,business,office,institution,other'],
            'label' => ['nullable', 'string', 'max:100'],
            'building_name' => ['nullable', 'string', 'max:160'],
            'unit_number' => ['nullable', 'string', 'max:50'],
            'floor_number' => ['nullable', 'string', 'max:50'],
        ]);

        $validated = collect($validated)->map(fn ($value) => $value === '' ? null : $value)->all();
        $result = $this->addressService->register($validated, $request->user());

        return response()->json([
            'success' => true,
            'existing' => $result['existing'],
            'message' => $result['existing']
                ? 'Anwani iliyosajiliwa tayari imepatikana karibu na eneo hili.'
                : 'Anwani imesajiliwa kikamilifu.',
            'address' => $this->publicAddress($result['address']),
        ], $result['existing'] ? 200 : 201);
    }

    public function show(string $digitalAddress): JsonResponse
    {
        $key = 'public_address:'.strtolower($digitalAddress);
        $public = Cache::remember($key, now()->addMinutes(5), function () use ($digitalAddress) {
            $address = Address::with('supersededBy')->whereRaw('LOWER(digital_address) = ?', [strtolower($digitalAddress)])->first();
            return $address ? $this->publicAddress($address) : null;
        });
        if (!$public) return response()->json(['message' => 'Anwani haijapatikana.'], 404);
        return response()->json(['success' => true, 'address' => $public]);
    }

    private function publicAddress(Address $address): array
    {
        return [
            'digital_address' => $address->digital_address,
            'latitude' => $address->latitude,
            'longitude' => $address->longitude,
            'region' => $address->region,
            'district' => $address->district,
            'ward' => $address->ward,
            'neighbourhood' => $address->neighbourhood,
            'road' => $address->road,
            'postcode' => $address->postcode,
            'display_name' => $address->display_name,
            'source_type' => $address->source_type,
            'gps_accuracy' => $address->gps_accuracy,
            'verified' => $address->verified,
            'status' => $address->status,
            'created_at' => $address->created_at?->toIso8601String(),
            'ownership_status' => $address->isClaimed() ? 'claimed' : 'unclaimed',
            'verification_status' => $address->verification_status ?? ($address->verified ? 'verified' : 'unverified'),
            'verified_at' => $address->verified_at?->toIso8601String(),
            'address_type' => $address->address_type ?? 'residential',
            'address_type_label' => Address::TYPE_LABELS[$address->address_type ?? 'residential'] ?? 'Makazi',
            'label' => $address->label,
            'building_name' => $address->building_name,
            'unit_number' => $address->unit_is_public ? $address->unit_number : null,
            'lifecycle_status' => $address->status,
            'replacement_digital_address' => $address->supersededBy?->digital_address,
        ];
    }
}
