<?php

namespace Tests\Feature;

use App\Enums\ParcelEventType;
use App\Models\District;
use App\Models\EvidenceFile;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Services\VerificationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CorePlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_tracking_page_loads_seeded_parcel(): void
    {
        $parcel = Parcel::query()->firstOrFail();

        $response = $this->get(route('portal.track', ['tracking_no' => $parcel->tracking_no]));

        $response->assertOk();
        $response->assertSee($parcel->tracking_no);
    }

    public function test_operator_cannot_access_macra_command_centre(): void
    {
        $operatorAdmin = User::query()->where('email', 'admin@mkc.mock')->firstOrFail();

        $response = $this->actingAs($operatorAdmin)->get(route('macra.dashboard'));

        $response->assertForbidden();
    }

    public function test_macra_command_centre_allows_confirmed_mfa_officer(): void
    {
        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();

        $response = $this->actingAs($officer)
            ->withSession(['mfa_passed_at' => now()->toIso8601String()])
            ->get(route('macra.dashboard'));

        $response->assertOk();
    }

    public function test_agent_sync_is_idempotent_for_duplicate_client_uuid_and_batch(): void
    {
        $agentUser = User::query()->where('email', 'agent@mkc.mock')->firstOrFail();
        $origin = District::query()->where('name', 'Lilongwe')->firstOrFail();
        $destination = District::query()->where('name', 'Blantyre')->firstOrFail();
        $clientParcelUuid = '3fa85f64-5717-4562-b3fc-2c963f66afa6';
        $batchId = '4fa85f64-5717-4562-b3fc-2c963f66afa7';

        Sanctum::actingAs($agentUser, ['agent']);

        $payload = [
            'batch_id' => $batchId,
            'device_uuid' => 'demo-device-mkc-001',
            'parcels' => [[
                'client_parcel_uuid' => $clientParcelUuid,
                'sender_name' => 'Test Sender',
                'sender_phone' => '+265991111111',
                'receiver_name' => 'Test Receiver',
                'receiver_phone' => '+265992222222',
                'origin_district_id' => $origin->id,
                'destination_district_id' => $destination->id,
                'service_type' => 'standard',
                'weight_kg' => 1.25,
                'declared_value_mwk' => 10000,
                'consents' => [
                    'sender.sms' => true,
                    'receiver.sms' => true,
                ],
            ]],
            'events' => [],
        ];

        $first = $this->postJson(route('api.agent.sync'), $payload);

        $first->assertOk()
            ->assertJsonPath('summary.accepted', 1)
            ->assertJsonPath('parcels.0.status', 'accepted');

        $second = $this->postJson(route('api.agent.sync'), $payload);

        $second->assertOk()
            ->assertJsonPath('duplicate_batch', true)
            ->assertJsonPath('summary.accepted', 1);

        $this->assertSame(1, Parcel::query()
            ->where('client_parcel_uuid', $clientParcelUuid)
            ->count());
    }

    public function test_complainant_can_attach_evidence_and_macra_can_download_it(): void
    {
        Storage::fake('local');

        $response = $this->post(route('portal.complaints.store'), [
            'name' => 'Evidence Test Complainant',
            'phone' => '+265991333333',
            'email' => 'evidence@example.mw',
            'category' => 'damaged',
            'description' => 'The parcel package arrived with clear damage.',
            'priority' => 'high',
            'evidence' => [
                UploadedFile::fake()->create('damage.pdf', 100, 'application/pdf'),
            ],
        ]);

        $response->assertRedirect();

        $evidence = EvidenceFile::query()->firstOrFail();
        $this->assertNotSame('', $evidence->sha256);
        Storage::disk('local')->assertExists($evidence->path);

        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();

        $download = $this->actingAs($officer)
            ->withSession(['mfa_passed_at' => now()->toIso8601String()])
            ->get(route('macra.complaints.evidence.download', $evidence));

        $download->assertOk();
    }

    public function test_customer_can_register_and_open_private_parcel_centre(): void
    {
        $response = $this->post(route('customer.register.submit'), [
            'name' => 'New DPCRIS Customer',
            'phone' => '+265991444444',
            'email' => 'customer.new@example.mw',
            'password' => 'Customer#2026',
            'password_confirmation' => 'Customer#2026',
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $dashboard = $this->get(route('customer.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('My parcel centre');
    }

    public function test_merchant_can_register_and_create_pending_account(): void
    {
        $operator = Operator::query()->firstOrFail();

        $response = $this->post(route('merchant.register.submit'), [
            'business_name' => 'Example Malawi Store',
            'registration_no' => 'BR-2026-001',
            'contact_phone' => '+265991555555',
            'contact_email' => 'merchant.new@example.mw',
            'operator_id' => $operator->id,
            'password' => 'Merchant#2026',
            'password_confirmation' => 'Merchant#2026',
        ]);

        $response->assertRedirect(route('merchant.dashboard'));

        $dashboard = $this->get(route('merchant.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('pending');
    }

    public function test_verified_recipient_can_confirm_delivery(): void
    {
        $parcel = Parcel::query()->where('status', '!=', 'collected')->firstOrFail();
        $verification = app(VerificationService::class);
        $started = $verification->start($parcel, 'receiver');
        $verified = $verification->verify($started['session'], $started['code']);

        $this->assertTrue($verified['ok']);

        $this->withSession([
            'tracking_tokens.'.$parcel->id => $verified['token'],
        ]);

        $response = $this->post(route('portal.track.confirm_delivery', $parcel->tracking_no), [
            'recipient_name' => $parcel->receiver_name,
            'notes' => 'Received in person.',
        ]);

        $response->assertRedirect();
        $this->assertSame('collected', $parcel->fresh()->status);
    }

    public function test_local_parcel_update_appears_in_customer_message_inbox(): void
    {
        $parcel = Parcel::query()->firstOrFail();
        $phone = $parcel->receiver_phone;

        $registration = $this->post(route('customer.register.submit'), [
            'name' => 'Local Inbox Customer',
            'phone' => $phone,
            'email' => 'local.inbox@example.mw',
            'password' => 'Inbox#2026',
            'password_confirmation' => 'Inbox#2026',
        ]);
        $registration->assertRedirect(route('customer.dashboard'));

        app(NotificationDispatcher::class)->notifyParcelEvent($parcel, ParcelEventType::InTransit);

        $messages = $this->get(route('customer.messages'));
        $messages->assertOk();
        $messages->assertSee('DPCRIS');
    }
}
