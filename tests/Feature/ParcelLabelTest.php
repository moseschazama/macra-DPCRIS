<?php

namespace Tests\Feature;

use App\Models\Operator;
use App\Models\Parcel;
use App\Models\User;
use App\Services\ParcelLabelService;
use App\Support\QrCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParcelLabelTest extends TestCase
{
    use RefreshDatabase;

    private Parcel $parcel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->parcel = Parcel::query()
            ->whereHas('operator', fn ($query) => $query->where('short_code', 'MKC'))
            ->firstOrFail();
    }

    public function test_qr_matrix_matches_a_known_good_encoding(): void
    {
        // The hash comes from the qrcode npm package (byte mode, level M) for the same text.
        $matrix = QrCode::matrix('https://dpcris.mw/track/DP-2026-000123');

        $this->assertCount(29, $matrix);
        $this->assertSame('43138c2b7eceb391f5fea34e8c11b612afea5fd1', sha1((string) json_encode($matrix)));
    }

    public function test_payload_is_a_public_tracking_link_without_personal_data(): void
    {
        $label = app(ParcelLabelService::class)->label($this->parcel);

        $this->assertStringContainsString('tracking_no='.$this->parcel->tracking_no, $label['payload']);
        $this->assertStringContainsString('track', $label['payload']);
        $this->assertStringNotContainsString((string) $this->parcel->sender_phone, $label['payload']);
        $this->assertNotEmpty($label['matrix']);
        $this->assertSame($label['tracking_no'], $this->parcel->tracking_no);
    }

    public function test_operator_can_open_the_printable_label(): void
    {
        $admin = User::query()->where('email', 'admin@mkc.mock')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('operator.parcels.label', $this->parcel))
            ->assertOk()
            ->assertSee($this->parcel->tracking_no)
            ->assertSee('<svg', false)
            ->assertSee('Print label');
    }

    public function test_operator_cannot_print_another_operators_label(): void
    {
        $admin = User::query()->where('email', 'admin@mkc.mock')->firstOrFail();
        $other = Parcel::query()
            ->whereHas('operator', fn ($query) => $query->where('short_code', '!=', 'MKC'))
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('operator.parcels.label', $other))
            ->assertNotFound();
    }

    public function test_agent_api_returns_the_label_for_its_own_parcel(): void
    {
        $agentUser = User::query()->where('email', 'agent@mkc.mock')->firstOrFail();
        Sanctum::actingAs($agentUser, ['agent']);

        $response = $this->getJson(route('api.agent.parcels.label', ['trackingNo' => $this->parcel->tracking_no]))
            ->assertOk()
            ->assertJsonPath('label.tracking_no', $this->parcel->tracking_no);

        $matrix = $response->json('label.matrix');
        $this->assertIsArray($matrix);
        $this->assertNotEmpty($matrix);
        $this->assertMatchesRegularExpression('/^[01]+$/', $matrix[0]);
        $this->assertStringContainsString('tracking_no=', $response->json('label.payload'));
    }

    public function test_agent_api_hides_parcels_from_other_operators(): void
    {
        $agentUser = User::query()->where('email', 'agent@mkc.mock')->firstOrFail();
        Sanctum::actingAs($agentUser, ['agent']);

        $otherOperator = Operator::query()->where('short_code', '!=', 'MKC')->firstOrFail();
        $foreign = Parcel::query()->where('operator_id', $otherOperator->id)->firstOrFail();

        $this->getJson(route('api.agent.parcels.label', ['trackingNo' => $foreign->tracking_no]))
            ->assertNotFound();
    }
}
