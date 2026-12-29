<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\District;
use App\Models\Parcel;
use App\Models\VerificationSession;
use App\Services\AuditLogger;
use App\Services\ChatbotService;
use App\Services\ComplaintService;
use App\Services\VerificationService;
use App\Support\Mask;
use App\Support\ParcelEventLabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicController extends Controller
{
    public function districts(): JsonResponse
    {
        return response()->json([
            'districts' => District::query()->orderBy('name')->get(['id', 'name', 'region']),
        ]);
    }

    public function track(Request $request, string $trackingNo, VerificationService $verification): JsonResponse
    {
        $parcel = $this->findParcel($trackingNo);

        if ($parcel === null) {
            return response()->json(['error' => 'not_found', 'message' => 'No parcel found with that tracking number.'], 404);
        }

        $token = $request->header('X-Verification-Token');
        $verified = $verification->hasValidToken($parcel, is_string($token) ? $token : null);

        $parcel->load(['operator', 'originDistrict', 'destinationDistrict', 'serviceStandard']);
        $events = $parcel->events()->with('district')->get();

        return response()->json([
            'tracking_no' => $parcel->tracking_no,
            'operator' => $parcel->operator?->only(['name', 'short_code']),
            'service_type' => $parcel->service_type,
            'origin' => $parcel->originDistrict?->name,
            'destination' => $parcel->destinationDistrict?->name,
            'status' => $parcel->status,
            'status_label' => $parcel->statusEnum()->label(),
            'service_state' => $parcel->service_state,
            'service_state_label' => $parcel->serviceStateEnum()->label(),
            'risk_band' => $parcel->risk_band,
            'registered_at' => $parcel->registered_at?->toIso8601String(),
            'commitment_due_at' => $parcel->commitment_due_at?->toIso8601String(),
            'delivered_at' => $parcel->delivered_at?->toIso8601String(),
            'verified' => $verified,
            'sender' => [
                'name' => $verified ? $parcel->sender_name : Mask::name($parcel->sender_name),
                'phone' => $verified ? $parcel->sender_phone : Mask::phone($parcel->sender_phone),
            ],
            'receiver' => [
                'name' => $verified ? $parcel->receiver_name : Mask::name($parcel->receiver_name),
                'phone' => $verified ? $parcel->receiver_phone : Mask::phone($parcel->receiver_phone),
            ],
            'timeline' => $events->map(fn ($event) => [
                'type' => $event->type,
                'label' => ParcelEventLabel::for($event->type),
                'occurred_at' => $event->occurred_at?->toIso8601String(),
                'district' => $event->district?->name,
                'notes' => $verified ? $event->notes : null,
            ])->values(),
            'verification' => $verified
                ? null
                : 'Personal details are masked. Request a one-time code sent to the sender or receiver phone to view full details for 30 minutes.',
        ]);
    }

    public function startVerification(Request $request, string $trackingNo, VerificationService $verification, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'contact_type' => ['nullable', 'in:sender,receiver'],
        ]);

        $parcel = $this->findParcel($trackingNo);
        if ($parcel === null) {
            return response()->json(['error' => 'not_found', 'message' => 'No parcel found with that tracking number.'], 404);
        }

        $contactType = (string) ($data['contact_type'] ?? 'receiver');
        $result = $verification->start($parcel, $contactType);

        $audit->log('api.verification_started', $parcel, [
            'contact_type' => $contactType,
            'verification_session' => $result['session']->public_id,
        ], null, 'guest', 'API guest');

        return response()->json([
            'verification_session' => $result['session']->public_id,
            'channel' => 'sms',
            'destination_masked' => $result['masked'],
            'expires_at' => $result['session']->expires_at?->toIso8601String(),
            'demo_code' => config('dpcris.demo.reveal_otp') ? $result['code'] : null,
            'message' => 'A one-time code was sent to the masked phone number.',
        ], 201);
    }

    public function verify(Request $request, string $sessionPublicId, VerificationService $verification, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $session = VerificationSession::query()->where('public_id', $sessionPublicId)->first();
        if ($session === null) {
            return response()->json(['error' => 'not_found', 'message' => 'Verification session not found.'], 404);
        }

        $result = $verification->verify($session, $data['code']);

        if (! $result['ok']) {
            return response()->json([
                'error' => $result['error'] ?? 'invalid_code',
                'message' => match ($result['error'] ?? '') {
                    'expired' => 'This code has expired. Request a new one.',
                    'too_many_attempts' => 'Too many attempts. Request a new code.',
                    default => 'The code you entered is incorrect.',
                },
            ], 422);
        }

        $audit->log('api.verification_passed', $session->parcel, [
            'verification_session' => $session->public_id,
        ], null, 'guest', 'API guest');

        return response()->json([
            'token' => $result['token'],
            'expires_in_minutes' => (int) config('dpcris.verification.token_ttl_minutes', 30),
            'message' => 'Send this token in the X-Verification-Token header to view full parcel details.',
        ]);
    }

    public function chat(Request $request, string $trackingNo, ChatbotService $chatbot, VerificationService $verification): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:500']]);

        $parcel = $this->findParcel($trackingNo);
        if ($parcel === null) {
            return response()->json(['error' => 'not_found', 'message' => 'No parcel found with that tracking number.'], 404);
        }

        $token = $request->header('X-Verification-Token');
        $verified = $verification->hasValidToken($parcel, is_string($token) ? $token : null);

        $answer = $chatbot->respond($parcel, $data['message'], $verified);

        return response()->json(array_merge($answer, [
            'rule_version' => ChatbotService::RULE_VERSION,
            'message' => $data['message'],
        ]));
    }

    public function complaintStore(Request $request, ComplaintService $complaints): JsonResponse
    {
        $data = $request->validate([
            'tracking_no' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'category' => ['required', 'in:delay,lost,damaged,overcharge,conduct,licence,other'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['nullable', 'in:normal,high,urgent'],
        ]);

        $parcel = null;
        if (! empty($data['tracking_no'])) {
            $parcel = $this->findParcel($data['tracking_no']);
            if ($parcel === null) {
                throw ValidationException::withMessages(['tracking_no' => ['No parcel found with that tracking number.']]);
            }
        }

        $complaint = $complaints->create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'category' => $data['category'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? 'normal',
        ], $parcel);

        return response()->json([
            'reference' => $complaint->reference,
            'status' => $complaint->status,
            'status_label' => $complaint->statusEnum()->label(),
            'message' => 'Complaint registered. Keep the reference for follow-up.',
        ], 201);
    }

    public function complaintShow(string $reference): JsonResponse
    {
        $complaint = Complaint::query()
            ->with(['operator', 'parcel', 'events'])
            ->where('reference', strtoupper(trim($reference)))
            ->first();

        if ($complaint === null) {
            return response()->json(['error' => 'not_found', 'message' => 'Complaint not found.'], 404);
        }

        return response()->json([
            'reference' => $complaint->reference,
            'category' => $complaint->category,
            'priority' => $complaint->priority,
            'status' => $complaint->status,
            'status_label' => $complaint->statusEnum()->label(),
            'operator' => $complaint->operator?->only(['name', 'short_code']),
            'tracking_no' => $complaint->parcel?->tracking_no,
            'created_at' => $complaint->created_at?->toIso8601String(),
            'resolved_at' => $complaint->resolved_at?->toIso8601String(),
            'resolution_summary' => $complaint->resolution_summary,
            'satisfaction_rating' => $complaint->satisfaction_rating,
            'timeline' => $complaint->events->map(fn ($event) => [
                'type' => $event->type,
                'actor' => $event->actor_type,
                'body' => $event->body,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    private function findParcel(string $trackingNo): ?Parcel
    {
        return Parcel::query()->where('tracking_no', strtoupper(trim($trackingNo)))->first();
    }
}
