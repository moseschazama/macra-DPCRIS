<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Operator;
use App\Models\User;
use App\Services\ParcelRegistrationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_can_register_from_the_mobile_app(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile Customer',
            'phone' => '+265991234599',
            'email' => 'mobile.customer@demo.mock',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('abilities', ['consumer'])
            ->assertJsonPath('user.email', 'mobile.customer@demo.mock');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'mobile.customer@demo.mock']);
        $this->assertDatabaseHas('customers', ['name' => 'Mobile Customer']);
    }

    public function test_mobile_registration_cannot_create_an_agent_account(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Pretend Agent',
            'phone' => '+265991234598',
            'email' => 'pretend.agent@demo.mock',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'agent',
            'abilities' => ['agent'],
        ])->assertCreated();

        $user = User::query()->where('email', 'pretend.agent@demo.mock')->firstOrFail();
        $this->assertTrue($user->hasRole('consumer'));
        $this->assertFalse($user->hasRole('agent'));
    }

    public function test_customer_registration_rejects_a_duplicate_email(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate',
            'phone' => '+265991234597',
            'email' => 'consumer@demo.mock',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422);
    }

    public function test_customer_sees_only_parcels_linked_to_their_contact_details(): void
    {
        $consumer = User::query()->where('email', 'consumer@demo.mock')->firstOrFail();
        $operator = Operator::query()->orderBy('id')->firstOrFail();
        $origin = District::query()->where('name', 'Lilongwe')->firstOrFail();
        $destination = District::query()->where('name', 'Blantyre')->firstOrFail();

        app(ParcelRegistrationService::class)->register([
            'operator_id' => $operator->id,
            'origin_district_id' => $origin->id,
            'destination_district_id' => $destination->id,
            'service_type' => 'standard',
            'weight_kg' => 2,
            'sender_name' => 'Chikondi Banda',
            'sender_phone' => '+265991234567',
            'receiver_name' => 'Test Receiver',
            'receiver_phone' => '+265992222333',
        ], 'dashboard', null, null, null, now(), []);

        Sanctum::actingAs($consumer, ['consumer']);

        $response = $this->getJson('/api/v1/customer/parcels');

        $response->assertOk();
        $this->assertCount(1, $response->json('parcels'));
        $this->assertSame('sender', $response->json('parcels.0.role'));
    }

    public function test_agent_token_cannot_read_the_customer_parcel_centre(): void
    {
        $agentUser = User::query()->where('email', 'agent@mkc.mock')->firstOrFail();
        Sanctum::actingAs($agentUser, ['agent']);

        $this->getJson('/api/v1/customer/parcels')->assertForbidden();
    }
}
