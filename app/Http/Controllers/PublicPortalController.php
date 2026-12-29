<?php

namespace App\Http\Controllers;

use App\Enums\ParcelEventType;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\ComplianceAlert;
use App\Models\District;
use App\Models\EvidenceFile;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ParcelTrace;
use App\Models\VerificationSession;
use App\Services\AuditLogger;
use App\Services\ChatbotService;
use App\Services\ComplaintService;
use App\Services\ParcelEventService;
use App\Services\VerificationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function home(): View
    {
        $stats = ['operators' => 0, 'parcels' => 0, 'alerts' => 0, 'traces' => 0];

        try {
            $stats = [
                'operators' => Operator::query()->count(),
                'parcels' => Parcel::query()->count(),
                'alerts' => ComplianceAlert::query()->count(),
                'traces' => ParcelTrace::query()->count(),
            ];
        } catch (\Throwable) {
        }

        return view('public.home', ['stats' => $stats]);
    }

    public function track(Request $request, VerificationService $verification): View
    {
        $tracking = strtoupper(trim((string) $request->query('tracking_no', '')));
        $parcel = null;
        $verified = false;
        $timeline = [];

        if ($tracking !== '') {
            $parcel = Parcel::query()
                ->with(['operator', 'originDistrict', 'destinationDistrict', 'lastEvent', 'serviceStandard'])
                ->where('tracking_no', $tracking)
                ->first();

            if ($parcel !== null) {
                $token = $request->session()->get('tracking_tokens.'.$parcel->id);
                $verified = $verification->hasValidToken($parcel, is_string($token) ? $token : null);
                $timeline = $parcel->events()->with('district')->get();
            }
        }

        return view('public.track', compact('tracking', 'parcel', 'verified', 'timeline'));
    }

    public function startVerification(Request $request, string $trackingNo, VerificationService $verification, AuditLogger $audit): View
    {
        $parcel = Parcel::query()->with(['operator', 'originDistrict', 'destinationDistrict'])->where('tracking_no', strtoupper(trim($trackingNo)))->firstOrFail();
        $contactType = (string) $request->input('contact_type', 'receiver');
        $result = $verification->start($parcel, $contactType);

        $audit->log('portal.verification_started', $parcel, [
            'contact_type' => $contactType,
            'verification_session' => $result['session']->public_id,
        ], null, 'guest', 'Portal visitor');

        return view('public.track_otp', [
            'parcel' => $parcel,
            'sessionPublicId' => $result['session']->public_id,
            'masked' => $result['masked'],
            'demoCode' => config('dpcris.demo.reveal_otp') ? $result['code'] : null,
        ]);
    }

    public function submitVerification(Request $request, string $sessionPublicId, VerificationService $verification, AuditLogger $audit): RedirectResponse
    {
        $session = VerificationSession::query()->where('public_id', $sessionPublicId)->firstOrFail();
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $result = $verification->verify($session, $data['code']);

        if (! $result['ok']) {
            $messages = [
                'expired' => 'This code has expired. Request a new code.',
                'too_many_attempts' => 'Too many incorrect attempts. Request a new code.',
                'invalid_code' => 'The code you entered is incorrect.',
            ];

            throw ValidationException::withMessages([
                'code' => $messages[$result['error'] ?? 'invalid_code'] ?? 'Verification failed.',
            ]);
        }

        $parcel = $session->parcel;
        $request->session()->put('tracking_tokens.'.$parcel->id, $result['token']);

        $audit->log('portal.verification_passed', $parcel, [
            'verification_session' => $session->public_id,
        ], null, 'guest', 'Portal visitor');

        return redirect()
            ->route('portal.track', ['tracking_no' => $parcel->tracking_no])
            ->with('status', 'Identity verified. Full parcel details are visible for 30 minutes on this device.');
    }

    public function confirmDelivery(
        Request $request,
        string $trackingNo,
        VerificationService $verification,
        ParcelEventService $events,
        AuditLogger $audit,
    ): RedirectResponse {
        $parcel = Parcel::query()->where('tracking_no', strtoupper(trim($trackingNo)))->firstOrFail();
        $token = $request->session()->get('tracking_tokens.'.$parcel->id);

        abort_unless(
            $verification->hasValidToken($parcel, is_string($token) ? $token : null),
            403,
            'Identity verification is required to confirm receipt.',
        );
        abort_if(in_array($parcel->status, ['collected', 'cancelled', 'returned'], true), 422, 'This parcel is already closed.');

        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $events->record($parcel, ParcelEventType::Collected, now(), [
                'source' => 'consumer',
                'actor_type' => 'consumer',
                'district_id' => $parcel->destination_district_id,
                'notes' => 'Verified receipt confirmed by '.$data['recipient_name'].($data['notes'] ? '. '.$data['notes'] : ''),
                'payload' => ['recipient_name' => $data['recipient_name'], 'verification_required' => true],
            ]);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages(['recipient_name' => $exception->getMessage()]);
        }

        $audit->log('portal.delivery_confirmed', $parcel, [
            'recipient_name' => $data['recipient_name'],
            'tracking_no' => $parcel->tracking_no,
        ], $request->user()?->id, 'consumer', $data['recipient_name']);

        return redirect()
            ->route('portal.track', ['tracking_no' => $parcel->tracking_no])
            ->with('status', 'Delivery receipt confirmed.');
    }

    public function chat(Request $request): View
    {
        $tracking = strtoupper(trim((string) $request->query('tracking_no', '')));

        return view('public.chat', [
            'trackingNo' => $tracking,
            'message' => null,
            'answer' => null,
            'parcel' => null,
        ]);
    }

    public function chatRespond(Request $request, ChatbotService $chatbot, VerificationService $verification): View
    {
        $data = $request->validate([
            'tracking_no' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:500'],
        ]);

        $tracking = strtoupper(trim($data['tracking_no']));
        $parcel = Parcel::query()->where('tracking_no', $tracking)->first();

        if ($parcel === null) {
            throw ValidationException::withMessages([
                'tracking_no' => 'No parcel was found with that tracking number.',
            ]);
        }

        $token = $request->session()->get('tracking_tokens.'.$parcel->id);
        $verified = $verification->hasValidToken($parcel, is_string($token) ? $token : null);
        $answer = $chatbot->respond($parcel, $data['message'], $verified);

        return view('public.chat', [
            'trackingNo' => $tracking,
            'message' => $data['message'],
            'answer' => $answer,
            'parcel' => $parcel,
        ]);
    }

    public function complaintsCreate(Request $request): View|RedirectResponse
    {
        $reference = strtoupper(trim((string) $request->query('reference', '')));

        if ($reference !== '') {
            return redirect()->route('portal.complaints.show', $reference);
        }

        return view('public.complaints', [
            'trackingNo' => strtoupper(trim((string) $request->query('tracking_no', ''))),
        ]);
    }

    public function complaintsStore(Request $request, ComplaintService $complaints): RedirectResponse
    {
        $data = $request->validate([
            'tracking_no' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'category' => ['required', 'in:delay,lost,damaged,overcharge,conduct,licence,other'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['nullable', 'in:normal,high,urgent'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $parcel = null;

        if (! empty($data['tracking_no'])) {
            $parcel = Parcel::query()->where('tracking_no', strtoupper(trim($data['tracking_no'])))->first();

            if ($parcel === null) {
                throw ValidationException::withMessages([
                    'tracking_no' => 'No parcel was found with that tracking number.',
                ]);
            }
        }

        $complaint = $complaints->create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'category' => $data['category'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? 'normal',
        ], $parcel, $request->user());

        foreach ($request->file('evidence', []) as $upload) {
            $path = $upload->store('evidence/complaints/'.$complaint->reference, 'local');

            EvidenceFile::query()->create([
                'public_id' => (string) Str::ulid(),
                'complaint_id' => $complaint->id,
                'parcel_id' => $parcel?->id,
                'uploaded_by_type' => $request->user() ? 'user' : 'consumer',
                'uploaded_by_id' => $request->user()?->id,
                'original_name' => $upload->getClientOriginalName(),
                'disk' => 'local',
                'path' => $path,
                'mime' => $upload->getClientMimeType() ?: 'application/octet-stream',
                'size_bytes' => (int) $upload->getSize(),
                'sha256' => hash_file('sha256', $upload->getRealPath()),
                'visibility' => 'involved_parties',
                'created_at' => now(),
            ]);
        }

        return redirect()
            ->route('portal.complaints.show', $complaint->reference)
            ->with('status', 'Complaint registered. Your reference is '.$complaint->reference.'.');
    }

    public function complaintsShow(string $reference): View
    {
        $complaint = Complaint::query()
            ->with(['parcel', 'operator', 'events.user'])
            ->where('reference', strtoupper(trim($reference)))
            ->firstOrFail();

        return view('public.complaint_show', compact('complaint'));
    }

    public function complaintsSurvey(Request $request, string $reference, ComplaintService $complaints): RedirectResponse
    {
        $complaint = Complaint::query()->where('reference', strtoupper(trim($reference)))->firstOrFail();

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $complaints->submitSurvey($complaint, (int) $data['rating'], $data['comment'] ?? null);

        return redirect()
            ->route('portal.complaints.show', $complaint->reference)
            ->with('status', 'Thank you for your feedback.');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function sendParcel(): View
    {
        $operators = Operator::query()->where('status', 'active')->orderBy('name')->get();
        $districts = District::query()->orderBy('name')->get();

        return view('public.send', compact('operators', 'districts'));
    }

    public function servicePoints(Request $request): View
    {
        $districtId = $request->integer('district_id');
        $operatorId = $request->integer('operator_id');
        $query = Branch::query()->with(['operator', 'district'])->whereHas('operator', fn ($q) => $q->where('status', 'active'));

        if ($districtId > 0) {
            $query->where('district_id', $districtId);
        }
        if ($operatorId > 0) {
            $query->where('operator_id', $operatorId);
        }

        return view('public.service_points', [
            'branches' => $query->orderBy('name')->paginate(20)->withQueryString(),
            'districts' => District::query()->orderBy('name')->get(),
            'operators' => Operator::query()->where('status', 'active')->orderBy('name')->get(),
            'districtId' => $districtId,
            'operatorId' => $operatorId,
        ]);
    }

    public function help(): View
    {
        return view('public.help');
    }

    public function apiDocs(): View
    {
        return view('public.api_docs');
    }
}
