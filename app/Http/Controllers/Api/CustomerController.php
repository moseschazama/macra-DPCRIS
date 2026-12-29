<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Parcel;
use App\Support\ParcelEventLabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Parcels linked to the signed-in customer by phone or email hash.
     */
    public function parcels(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        $phoneHash = $customer->phone_hash;
        $emailHash = $customer->email_hash;

        $parcels = Parcel::query()
            ->where(function ($query) use ($phoneHash, $emailHash) {
                $query->where('sender_phone_hash', $phoneHash)
                    ->orWhere('receiver_phone_hash', $phoneHash);
                if ($emailHash !== null) {
                    $query->orWhere('sender_email_hash', $emailHash)
                        ->orWhere('receiver_email_hash', $emailHash);
                }
            })
            ->with(['operator', 'originDistrict', 'destinationDistrict', 'lastEvent'])
            ->orderByDesc('registered_at')
            ->limit(100)
            ->get()
            ->map(fn (Parcel $parcel) => [
                'tracking_no' => $parcel->tracking_no,
                'operator' => $parcel->operator?->only(['name', 'short_code']),
                'origin' => $parcel->originDistrict?->name,
                'destination' => $parcel->destinationDistrict?->name,
                'status' => $parcel->status,
                'status_label' => $parcel->statusEnum()->label(),
                'service_state' => $parcel->service_state,
                'service_state_label' => $parcel->serviceStateEnum()->label(),
                'role' => $parcel->sender_phone_hash === $phoneHash
                    || ($emailHash !== null && $parcel->sender_email_hash === $emailHash)
                        ? 'sender'
                        : 'receiver',
                'registered_at' => $parcel->registered_at?->toIso8601String(),
                'commitment_due_at' => $parcel->commitment_due_at?->toIso8601String(),
                'delivered_at' => $parcel->delivered_at?->toIso8601String(),
                'last_event' => $parcel->lastEvent !== null ? [
                    'type' => $parcel->lastEvent->type,
                    'label' => ParcelEventLabel::for($parcel->lastEvent->type),
                    'occurred_at' => $parcel->lastEvent->occurred_at?->toIso8601String(),
                ] : null,
            ])
            ->values();

        return response()->json(['parcels' => $parcels]);
    }

    /**
     * Complaints filed by the signed-in customer.
     */
    public function complaints(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        $complaints = Complaint::query()
            ->where('complainant_customer_id', $customer->id)
            ->with(['operator', 'parcel'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Complaint $complaint) => [
                'reference' => $complaint->reference,
                'category' => $complaint->category,
                'status' => $complaint->status,
                'status_label' => $complaint->statusEnum()->label(),
                'operator' => $complaint->operator?->only(['name', 'short_code']),
                'tracking_no' => $complaint->parcel?->tracking_no,
                'created_at' => $complaint->created_at?->toIso8601String(),
                'resolved_at' => $complaint->resolved_at?->toIso8601String(),
                'resolution_summary' => $complaint->resolution_summary,
            ])
            ->values();

        return response()->json(['complaints' => $complaints]);
    }

    private function customer(Request $request): Customer
    {
        $user = $request->user();

        abort_unless($user !== null, 401, 'Sign in is required.');
        abort_unless($user->status === 'active', 403, 'Account is not active.');
        abort_unless($user->hasRole('consumer'), 403, 'This endpoint requires a customer account.');

        $customer = $user->customer()->first();
        abort_if($customer === null, 403, 'No customer profile is linked to this account.');

        return $customer;
    }
}
