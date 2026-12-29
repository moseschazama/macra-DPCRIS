<?php

namespace Database\Seeders;

use App\Enums\ParcelEventType;
use App\Models\Agent;
use App\Models\Branch;
use App\Models\District;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\User;
use App\Services\ChatbotService;
use App\Services\ComplaintService;
use App\Services\ComplianceMonitor;
use App\Services\ParcelEventService;
use App\Services\ParcelRegistrationService;
use App\Services\TraceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    /** @var array<string, int> */
    private array $districtIds = [];

    /** @var array<string, Operator> */
    private array $operators = [];

    /** @var array<string, int> */
    private array $branchIds = [];

    /** @var array<string, User> */
    private array $users = [];

    private Carbon $now;

    private ParcelRegistrationService $registration;

    private ParcelEventService $events;

    private ComplianceMonitor $monitor;

    private TraceService $traces;

    private ComplaintService $complaints;

    private ChatbotService $chatbot;

    public function run(
        ParcelRegistrationService $registration,
        ParcelEventService $events,
        ComplianceMonitor $monitor,
        TraceService $traces,
        ComplaintService $complaints,
        ChatbotService $chatbot,
    ): void {
        $this->registration = $registration;
        $this->events = $events;
        $this->monitor = $monitor;
        $this->traces = $traces;
        $this->complaints = $complaints;
        $this->chatbot = $chatbot;
        $this->now = now();

        foreach (District::query()->get() as $district) {
            $this->districtIds[$district->name] = $district->id;
        }
        foreach (Operator::query()->get() as $operator) {
            $this->operators[$operator->short_code] = $operator;
        }
        foreach (Branch::query()->get() as $branch) {
            $this->branchIds[$branch->code] = $branch->id;
        }
        foreach (User::query()->get() as $user) {
            $this->users[$user->email] = $user;
        }

        $mkcAdmin = $this->users['admin@mkc.mock'];
        $mlkAdmin = $this->users['admin@mlk.mock'];
        $agentUser = $this->users['agent@mkc.mock'];
        $consumer = $this->users['consumer@demo.mock'];
        $macraOfficer = $this->users['macra.officer@dpcris.mw'];
        $agent = Agent::query()->where('user_id', $agentUser->id)->firstOrFail();

        $h = fn (int $hours): Carbon => $this->now->copy()->subHours($hours);

        $sms = ['sender' => ['sms' => true], 'receiver' => ['sms' => true, 'whatsapp' => true]];

        // A. Delivered on time (MKC, Lilongwe -> Blantyre, standard, 1.2 kg).
        $pA = $this->registerParcel('MKC', 'Lilongwe', 'Blantyre', 'standard', 1.2, $h(66),
            ['name' => 'Alinafe Zulu', 'phone' => '+265991100111'],
            ['name' => 'Chifundo Mataya', 'phone' => '+265992100112'],
            ['branch_id' => $this->branch('MKC-LLW'), 'declared_value_mwk' => 85000, 'consents' => $sms]);
        $this->event($pA, ParcelEventType::Dispatched, $h(62), $mkcAdmin, 'Lilongwe', ['notes' => 'Accepted at Lilongwe head office', 'latitude' => -13.9626, 'longitude' => 33.7741]);
        $this->event($pA, ParcelEventType::InTransit, $h(56), $mkcAdmin, 'Salima', ['notes' => 'In transit via Salima']);
        $this->event($pA, ParcelEventType::Arrived, $h(30), $mkcAdmin, 'Blantyre', ['notes' => 'Arrived at Blantyre branch', 'latitude' => -15.7861, 'longitude' => 35.0058]);
        $this->event($pA, ParcelEventType::Collected, $h(24), $mkcAdmin, 'Blantyre', ['notes' => 'Collected by consignee; ID checked']);
        $this->finalize($pA);

        // B. In transit on time, registered from the agent PWA (MKC, Lilongwe -> Mzimba, standard, 0.4 kg).
        $pB = $this->registerParcel('MKC', 'Lilongwe', 'Mzimba', 'standard', 0.4, $h(20),
            ['name' => 'Gerald Kachingwe', 'phone' => '+265991100121'],
            ['name' => 'Tamara Mkandawire', 'phone' => '+265992100122', 'email' => 'tamara.mkandawire@example.mw'],
            ['branch_id' => $this->branch('MKC-LLW'), 'source' => 'pwa', 'actor' => $agentUser, 'agent' => $agent,
                'consents' => ['sender' => ['sms' => true], 'receiver' => ['sms' => true, 'whatsapp' => true, 'email' => true]]]);
        $agentExtra = ['source' => 'pwa', 'actor_type' => 'agent', 'agent_id' => $agent->id];
        $this->event($pB, ParcelEventType::Dispatched, $h(16), $agentUser, 'Lilongwe', $agentExtra + ['notes' => 'Collected from sender at Area 3', 'latitude' => -13.9626, 'longitude' => 33.7741]);
        $this->event($pB, ParcelEventType::InTransit, $h(10), $agentUser, 'Kasungu', $agentExtra + ['notes' => 'Linehaul departed for Mzuzu']);
        $this->finalize($pB);

        // C. Delivered late, terminal (MKC, Lilongwe -> Blantyre, standard, 3.0 kg).
        $pC = $this->registerParcel('MKC', 'Lilongwe', 'Blantyre', 'standard', 3.0, $h(120),
            ['name' => 'Harold Msiska', 'phone' => '+265991100131'],
            ['name' => 'Naomi Chavula', 'phone' => '+265992100132'],
            ['branch_id' => $this->branch('MKC-LLW'), 'consents' => $sms]);
        $this->event($pC, ParcelEventType::Dispatched, $h(114), $mkcAdmin, 'Lilongwe', ['notes' => 'Accepted at Lilongwe head office']);
        $this->event($pC, ParcelEventType::InTransit, $h(100), $mkcAdmin, 'Salima', ['notes' => 'In transit via Salima']);
        $this->event($pC, ParcelEventType::Arrived, $h(46), $mkcAdmin, 'Blantyre', ['notes' => 'Arrived at Blantyre branch, one day behind schedule']);
        $this->event($pC, ParcelEventType::Collected, $h(40), $mkcAdmin, 'Blantyre', ['notes' => 'Collected by consignee']);
        $this->finalize($pC);

        // D. Delayed beyond the 72 h commitment, no scans for days: critical breach + risk, trace opened.
        $pD = $this->registerParcel('MKC', 'Lilongwe', 'Mzimba', 'standard', 4.0, $h(130),
            ['name' => 'Isabel Kanyama', 'phone' => '+265991100141'],
            ['name' => 'Blessings Kaunda', 'phone' => '+265992100142'],
            ['branch_id' => $this->branch('MKC-LLW'), 'consents' => $sms]);
        $this->event($pD, ParcelEventType::Dispatched, $h(124), $mkcAdmin, 'Lilongwe', ['notes' => 'Accepted at Lilongwe head office']);
        $this->event($pD, ParcelEventType::InTransit, $h(110), $mkcAdmin, 'Kasungu', ['notes' => 'Linehaul departed for Mzuzu']);
        $this->finalize($pD);

        // E. At risk and stale (MKC, Lilongwe -> Blantyre, standard, 0.8 kg).
        $pE = $this->registerParcel('MKC', 'Lilongwe', 'Blantyre', 'standard', 0.8, $h(58),
            ['name' => 'Japhet Nyirenda', 'phone' => '+265991100151'],
            ['name' => 'Loveness Gama', 'phone' => '+265992100152'],
            ['branch_id' => $this->branch('MKC-LLW'), 'consents' => $sms]);
        $this->event($pE, ParcelEventType::Dispatched, $h(54), $mkcAdmin, 'Lilongwe', ['notes' => 'Accepted at Lilongwe head office']);
        $this->event($pE, ParcelEventType::InTransit, $h(50), $mkcAdmin, 'Salima', ['notes' => 'In transit via Salima']);
        $this->finalize($pE);

        // F. Exception reported (MKC, Lilongwe -> Blantyre, standard, 2.1 kg).
        $pF = $this->registerParcel('MKC', 'Lilongwe', 'Blantyre', 'standard', 2.1, $h(40),
            ['name' => 'Kelvin Phiri', 'phone' => '+265991100161'],
            ['name' => 'Martha Soko', 'phone' => '+265992100162'],
            ['branch_id' => $this->branch('MKC-LLW'), 'consents' => $sms]);
        $this->event($pF, ParcelEventType::Dispatched, $h(34), $mkcAdmin, 'Lilongwe', ['notes' => 'Accepted at Lilongwe head office']);
        $this->event($pF, ParcelEventType::Exception, $h(8), $mkcAdmin, 'Blantyre', ['notes' => 'Damaged outer packaging at Blantyre hub; item repacked and held for review']);
        $this->finalize($pF);

        // G. Missing milestone: registered 30 h ago, never dispatched (MKC, Lilongwe -> Blantyre, standard, 0.3 kg).
        $pG = $this->registerParcel('MKC', 'Lilongwe', 'Blantyre', 'standard', 0.3, $h(30),
            ['name' => 'Lydia Mhango', 'phone' => '+265991100171'],
            ['name' => 'Daniel Mvula', 'phone' => '+265992100172'],
            ['branch_id' => $this->branch('MKC-LLW'), 'consents' => $sms]);
        $this->finalize($pG);

        // H. Tariff mismatch: MWK 4,000 charged against an approved MWK 5,500 tariff (MKC, Lilongwe -> Blantyre, 1.5 kg).
        $pH = $this->registerParcel('MKC', 'Lilongwe', 'Blantyre', 'standard', 1.5, $h(26),
            ['name' => 'Michael Chikwanda', 'phone' => '+265991100181'],
            ['name' => 'Ellen Chirwa', 'phone' => '+265992100182'],
            ['branch_id' => $this->branch('MKC-LLW'), 'applied_tariff_mwk' => 4000, 'consents' => $sms]);
        $this->event($pH, ParcelEventType::Dispatched, $h(20), $mkcAdmin, 'Lilongwe', ['notes' => 'Accepted at Lilongwe head office']);
        $this->event($pH, ParcelEventType::InTransit, $h(5), $mkcAdmin, 'Salima', ['notes' => 'In transit via Salima']);
        $this->finalize($pH);

        // I. Express parcel with a first-scan commitment clock (MKC, Lilongwe -> Zomba, express, 0.9 kg, 24 h standard).
        $pI = $this->registerParcel('MKC', 'Lilongwe', 'Zomba', 'express', 0.9, $h(12),
            ['name' => 'Nelson Mbewe', 'phone' => '+265991100191'],
            ['name' => 'Patricia Jere', 'phone' => '+265992100192'],
            ['branch_id' => $this->branch('MKC-LLW'), 'consents' => $sms]);
        $this->event($pI, ParcelEventType::Dispatched, $h(9), $mkcAdmin, 'Lilongwe', ['notes' => 'Express bag sealed and dispatched']);
        $this->event($pI, ParcelEventType::InTransit, $h(2), $mkcAdmin, 'Dedza', ['notes' => 'Express shuttle passing Dedza']);
        $this->finalize($pI);

        // J. MLK licence expired (expired 30 Nov 2026): critical licence alert, operator already responded to the trace.
        $pJ = $this->registerParcel('MLK', 'Lilongwe', 'Zomba', 'standard', 0.7, $h(30),
            ['name' => 'Olivia Kalua', 'phone' => '+265991100201'],
            ['name' => 'Richard Manda', 'phone' => '+265992100202'],
            ['branch_id' => $this->branch('MLK-LLW'), 'consents' => $sms]);
        $this->event($pJ, ParcelEventType::Dispatched, $h(26), $this->users['admin@mlk.mock'], 'Lilongwe', ['notes' => 'Accepted at Lilongwe depot']);
        $this->event($pJ, ParcelEventType::InTransit, $h(8), $this->users['admin@mlk.mock'], 'Dedza', ['notes' => 'In transit via Dedza']);
        $this->finalize($pJ);
        $traceJ = $this->traces->openTraceFor($pJ->fresh());
        if ($traceJ !== null) {
            $this->traces->respond($traceJ, $mlkAdmin, 'MLK confirms its licence renewal application is with MACRA and the parcel is scheduled for delivery tomorrow.');
        }

        // K. MFL cross-border parcel outside the licence scope ("Last-Mile Domestic Only").
        $pK = $this->registerParcel('MFL', 'Blantyre', 'Mwanza', 'cross_border', 2.5, $h(18),
            ['name' => 'Sarah Nkhoma', 'phone' => '+265991100211'],
            ['name' => 'Thomas Banda', 'phone' => '+265992100212'],
            ['branch_id' => $this->branch('MFL-BT'), 'consents' => $sms]);
        $this->event($pK, ParcelEventType::Dispatched, $h(14), $this->users['admin@mfl.mock'], 'Blantyre', ['notes' => 'Accepted at Blantyre hub for Mwanza']);
        $this->finalize($pK);

        // L. MCD licence expired (expired 1 Dec 2026); linked complaint investigated and resolved.
        $pL = $this->registerParcel('MCD', 'Lilongwe', 'Mwanza', 'cross_border', 1.1, $h(14),
            ['name' => 'Uchizi Kaonga', 'phone' => '+265991100221'],
            ['name' => 'Violet Lungu', 'phone' => '+265992100222'],
            ['branch_id' => $this->branch('MCD-BT'), 'consents' => $sms]);
        $this->event($pL, ParcelEventType::Dispatched, $h(10), $this->users['admin@mcd.mock'], 'Lilongwe', ['notes' => 'Collected for Mwanza border']);
        $this->finalize($pL);

        // M. Long-delayed MFL parcel whose trace response window has already lapsed (escalated).
        $pM = $this->registerParcel('MFL', 'Blantyre', 'Lilongwe', 'standard', 6.0, $h(170),
            ['name' => 'Wilson Mughogho', 'phone' => '+265991100231'],
            ['name' => 'Yamiko Mwale', 'phone' => '+265992100232'],
            ['branch_id' => $this->branch('MFL-BT'), 'consents' => $sms]);
        $this->event($pM, ParcelEventType::Dispatched, $h(164), $this->users['admin@mfl.mock'], 'Blantyre', ['notes' => 'Accepted at Blantyre hub']);
        $this->event($pM, ParcelEventType::InTransit, $h(150), $this->users['admin@mfl.mock'], 'Dedza', ['notes' => 'In transit via Dedza']);
        $this->finalize($pM);
        $traceM = $this->traces->openTraceFor($pM->fresh());
        if ($traceM !== null) {
            $traceM->forceFill(['due_at' => $this->now->copy()->subHours(2)])->save();
            $this->traces->escalateOverdue();
        }

        // Complaints.
        $c1 = $this->complaints->create([
            'name' => 'Grace Mwale',
            'phone' => '+265991110301',
            'email' => 'grace.mwale@example.mw',
            'category' => 'delay',
            'description' => 'My parcel from Lilongwe has been sitting on "dispatched" for days and MCD is not answering calls. I need it before Friday.',
            'priority' => 'high',
        ], $pL->fresh());
        $this->complaints->respond($c1->fresh(), $macraOfficer, 'Thank you for reporting. MACRA has contacted MCD management and requested a written update within 24 hours.');
        $this->complaints->updateStatus($c1->fresh(), $macraOfficer, 'resolved', 'MCD confirmed the parcel was held by customs paperwork at Mwanza and has released it for delivery. MCD was cautioned for failing to communicate.');
        $this->complaints->submitSurvey($c1->fresh(), 5, 'Very helpful follow-up, thank you.');

        $this->complaints->create([
            'name' => 'Chikondi Banda',
            'phone' => '+265991234567',
            'email' => 'consumer@demo.mock',
            'category' => 'delay',
            'description' => 'My parcel to Mzuzu was accepted in Lilongwe but there has been no movement for most of today. Please confirm it is still on track.',
            'priority' => 'normal',
        ], $pB->fresh(), $consumer);

        $c3 = $this->complaints->create([
            'name' => 'Esther Mvula',
            'phone' => '+265991110302',
            'category' => 'licence',
            'description' => 'A shop near Limbe market is advertising courier services but could not show a MACRA operating licence. Please investigate.',
            'priority' => 'high',
        ]);
        $this->complaints->respond($c3->fresh(), $macraOfficer, 'Thank you. This has been forwarded to the licensing inspection team for a site visit.');

        // Chatbot interactions (logged as AI actions).
        $this->chatbot->respond($pB->fresh(), 'Where is my parcel?', true);
        $this->chatbot->respond($pB->fresh(), 'Kodi katundu wanga ali kuti?', false);
        $this->chatbot->respond($pD->fresh(), 'My parcel has not moved for days. What can I do?', true);
    }

    /**
     * @param  array{name: string, phone: string, email?: string|null}  $sender
     * @param  array{name: string, phone: string, email?: string|null}  $receiver
     * @param  array<string, mixed>  $options
     */
    private function registerParcel(
        string $operatorCode,
        string $origin,
        string $destination,
        string $serviceType,
        float $weightKg,
        Carbon $registeredAt,
        array $sender,
        array $receiver,
        array $options = [],
    ): Parcel {
        $data = [
            'operator_id' => $this->operators[$operatorCode]->id,
            'origin_district_id' => $this->districtId($origin),
            'destination_district_id' => $this->districtId($destination),
            'service_type' => $serviceType,
            'weight_kg' => $weightKg,
            'sender_name' => $sender['name'],
            'sender_phone' => $sender['phone'],
            'sender_email' => $sender['email'] ?? null,
            'receiver_name' => $receiver['name'],
            'receiver_phone' => $receiver['phone'],
            'receiver_email' => $receiver['email'] ?? null,
            'branch_id' => $options['branch_id'] ?? null,
        ];

        if (array_key_exists('declared_value_mwk', $options)) {
            $data['declared_value_mwk'] = $options['declared_value_mwk'];
        }
        if (array_key_exists('applied_tariff_mwk', $options)) {
            $data['applied_tariff_mwk'] = $options['applied_tariff_mwk'];
        }

        // Monitoring is deferred (false) so historical parcels are evaluated once at their final state.
        return $this->registration->register(
            $data,
            $options['source'] ?? 'dashboard',
            $options['actor'] ?? null,
            $options['agent'] ?? null,
            null,
            $registeredAt,
            $options['consents'] ?? [],
            null,
            false,
        );
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function event(Parcel $parcel, ParcelEventType $type, Carbon $at, ?User $actor, string $district, array $extra = []): ParcelEvent
    {
        $options = array_merge([
            'source' => 'dashboard',
            'actor_type' => $actor !== null ? 'user' : 'system',
            'user_id' => $actor?->id,
            'district_id' => $this->districtId($district),
            'monitor' => false,
        ], $extra);

        return $this->events->record($parcel, $type, $at, $options);
    }

    private function finalize(Parcel $parcel): void
    {
        $this->monitor->evaluate($parcel->fresh());
    }

    private function districtId(string $name): int
    {
        return $this->districtIds[$name];
    }

    private function branch(string $code): int
    {
        return $this->branchIds[$code];
    }
}
