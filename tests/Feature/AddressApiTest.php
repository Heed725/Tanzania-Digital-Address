<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressApiTest extends TestCase
{
    use RefreshDatabase;

    private function authenticatedPost(array $payload)
    {
        return $this->actingAs(User::factory()->create())->postJson('/api/addresses', $payload);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'latitude' => -6.776542,
            'longitude' => 39.240317,
            'source_type' => 'map',
            'region' => 'Dar es Salaam',
            'district' => 'Kinondoni',
            'ward' => 'Kijitonyama',
            'neighbourhood' => 'Makumbusho',
            'road' => 'Sam Nujoma Road',
            'postcode' => null,
            'display_name' => 'Kijitonyama, Kinondoni, Dar es Salaam, Tanzania',
        ], $overrides);
    }

    public function test_an_address_can_be_registered_with_server_generated_id(): void
    {
        $response = $this->authenticatedPost($this->payload());
        $response->assertCreated()->assertJsonPath('success', true);
        $this->assertMatchesRegularExpression('/^TZ-DAR-KIN-[A-Z2-9]{4}$/', $response->json('address.digital_address'));
        $this->assertDatabaseHas('addresses', ['digital_address' => $response->json('address.digital_address')]);
    }

    public function test_digital_address_is_unique(): void
    {
        $first = $this->authenticatedPost($this->payload(['latitude' => -6.70, 'longitude' => 39.20]));
        $second = $this->authenticatedPost($this->payload(['latitude' => -6.71, 'longitude' => 39.20]));
        $this->assertNotSame($first->json('address.digital_address'), $second->json('address.digital_address'));
    }

    public function test_invalid_coordinates_are_rejected(): void
    {
        $this->authenticatedPost($this->payload(['latitude' => 100]))->assertUnprocessable();
    }

    public function test_registered_address_can_be_retrieved(): void
    {
        $created = $this->authenticatedPost($this->payload());
        $this->getJson('/api/addresses/'.$created->json('address.digital_address'))
            ->assertOk()->assertJsonPath('address.latitude', -6.776542);
    }

    public function test_unknown_address_returns_404(): void
    {
        $this->getJson('/api/addresses/TZ-DAR-NONE')->assertNotFound()->assertJson(['message' => 'Anwani haijapatikana.']);
    }

    public function test_nearby_registration_returns_existing_address(): void
    {
        $created = $this->authenticatedPost($this->payload());
        $duplicate = $this->authenticatedPost($this->payload(['latitude' => -6.77655, 'longitude' => 39.24032]));
        $duplicate->assertOk()->assertJsonPath('existing', true)->assertJsonPath('address.digital_address', $created->json('address.digital_address'));
        $this->assertSame(1, Address::count());
    }

    public function test_farther_location_can_be_registered_separately(): void
    {
        $this->authenticatedPost($this->payload());
        $this->authenticatedPost($this->payload(['latitude' => -6.780000, 'longitude' => 39.250000]))->assertCreated();
        $this->assertSame(2, Address::count());
    }

    public function test_gps_source_is_stored_without_live_id(): void
    {
        $response = $this->authenticatedPost($this->payload(['source_type' => 'gps', 'gps_accuracy' => 12]));
        $response->assertCreated()->assertJsonPath('address.source_type', 'gps');
        $this->assertStringStartsNotWith('LIVE-', $response->json('address.digital_address'));
    }
}
