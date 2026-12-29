<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\ComplaintEvent;
use App\Models\Customer;
use App\Models\Parcel;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ComplaintService
{
    public function __construct(
        private readonly PiiHasher $pii,
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?Parcel $parcel = null, ?User $user = null): Complaint
    {
        return DB::transaction(function () use ($data, $parcel, $user): Complaint {
            $phone = (string) $data['phone'];
            $email = isset($data['email']) && $data['email'] !== '' ? (string) $data['email'] : null;
            $name = trim((string) $data['name']);
            $phoneHash = $this->pii->hashPhone($phone);

            $customer = Customer::query()->firstOrCreate(
                ['phone_hash' => $phoneHash],
                [
                    'user_id' => $user?->id,
                    'name' => $name,
                    'phone_enc' => $this->pii->encrypt($phone),
                    'email_enc' => $this->pii->encrypt($email),
                    'email_hash' => $email !== null ? $this->pii->hashEmail($email) : null,
                ],
            );

            if ($customer->user_id === null && $user !== null) {
                $customer->update(['user_id' => $user->id]);
            }

            $complaint = Complaint::query()->create([
                'reference' => $this->nextReference(),
                'parcel_id' => $parcel?->id,
                'operator_id' => $parcel?->operator_id,
                'complainant_customer_id' => $customer->id,
                'complainant_name' => $name,
                'complainant_phone_enc' => $this->pii->encrypt($phone),
                'complainant_phone_hash' => $phoneHash,
                'complainant_email_enc' => $this->pii->encrypt($email),
                'category' => (string) $data['category'],
                'description' => trim((string) $data['description']),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'status' => ComplaintStatus::Submitted->value,
            ]);

            $this->addEvent($complaint, 'consumer', $user?->id, 'created', 'Complaint submitted', [
                'category' => $complaint->category,
                'parcel_id' => $parcel?->id,
            ]);

            $this->audit->log('complaint.created', $complaint, [
                'reference' => $complaint->reference,
                'category' => $complaint->category,
                'parcel_id' => $parcel?->id,
                'operator_id' => $complaint->operator_id,
            ], $user?->id, $user !== null ? 'user' : 'consumer', $complaint->complainant_name);

            $this->notifications->notifyComplainant($complaint, 'complaint_ack', [
                'status' => ComplaintStatus::Submitted->label(),
                'message' => 'We have received your complaint. Keep this reference for follow-up.',
            ]);

            return $complaint->fresh();
        });
    }

    public function addEvent(Complaint $complaint, string $actorType, ?int $userId, string $type, ?string $body = null, array $meta = []): ComplaintEvent
    {
        return ComplaintEvent::query()->create([
            'complaint_id' => $complaint->id,
            'actor_type' => $actorType,
            'user_id' => $userId,
            'type' => $type,
            'body' => $body,
            'meta' => $meta === [] ? null : $meta,
            'created_at' => now(),
        ]);
    }

    public function updateStatus(Complaint $complaint, User $user, string $status, ?string $note = null): Complaint
    {
        $newStatus = ComplaintStatus::tryFrom($status);
        abort_if($newStatus === null, 422, 'Invalid complaint status.');

        $old = $complaint->status;
        $updates = ['status' => $newStatus->value];

        if (in_array($newStatus, [ComplaintStatus::Resolved, ComplaintStatus::Rejected, ComplaintStatus::Closed], true)) {
            $updates['resolved_at'] = $complaint->resolved_at ?? now();
            if ($note !== null && $note !== '') {
                $updates['resolution_summary'] = $note;
            }
        }

        $complaint->update($updates);

        $this->addEvent($complaint, 'user', $user->id, 'status_changed', $note ?: "Status changed from {$old} to {$newStatus->value}", [
            'from' => $old,
            'to' => $newStatus->value,
        ]);

        $this->notifications->notifyComplainant($complaint, 'complaint_update', [
            'status' => $newStatus->label(),
            'message' => $note ?: 'Your complaint status has been updated.',
        ]);

        $this->audit->log('complaint.status_changed', $complaint, [
            'reference' => $complaint->reference,
            'from' => $old,
            'to' => $newStatus->value,
            'note' => $note,
        ]);

        return $complaint->fresh();
    }

    public function respond(Complaint $complaint, User $user, string $body): Complaint
    {
        $isMacra = $user->isMacra();
        $isOperator = $user->operator_id !== null && $user->operator_id === $complaint->operator_id;

        abort_unless($isMacra || $isOperator, 403);

        $this->addEvent($complaint, 'user', $user->id, 'operator_response', $body, [
            'responder' => $isOperator ? 'operator' : 'macra',
        ]);

        if (in_array($complaint->status, [ComplaintStatus::Submitted->value, ComplaintStatus::Acknowledged->value], true)) {
            $complaint->update(['status' => ComplaintStatus::Investigating->value]);
            $this->addEvent($complaint, 'user', $user->id, 'status_changed', 'Status changed to investigating', [
                'from' => ComplaintStatus::Submitted->value,
                'to' => ComplaintStatus::Investigating->value,
            ]);
        }

        $this->notifications->notifyComplainant($complaint, 'complaint_response', [
            'status' => $complaint->fresh()->statusEnum()->label(),
            'message' => $body,
        ]);

        $this->audit->log('complaint.responded', $complaint, [
            'reference' => $complaint->reference,
            'responder_type' => $isOperator ? 'operator' : 'macra',
        ]);

        return $complaint->fresh();
    }

    public function submitSurvey(Complaint $complaint, int $rating, ?string $comment = null): Complaint
    {
        abort_if($rating < 1 || $rating > 5, 422, 'Rating must be between 1 and 5.');

        $complaint->update([
            'satisfaction_rating' => $rating,
            'satisfaction_comment' => $comment,
        ]);

        $this->addEvent($complaint, 'consumer', null, 'survey_submitted', 'Satisfaction rating: '.$rating.'/5', [
            'rating' => $rating,
        ]);

        $this->audit->log('complaint.survey_submitted', $complaint, [
            'reference' => $complaint->reference,
            'rating' => $rating,
        ]);

        return $complaint->fresh();
    }

    private function nextReference(): string
    {
        return DB::transaction(function (): string {
            $key = 'complaint.sequence.'.now()->year;
            $setting = Setting::query()->where('key', $key)->lockForUpdate()->first();
            $next = $setting !== null ? ((int) ($setting->value['value'] ?? 0)) + 1 : 1;
            Setting::query()->updateOrCreate(['key' => $key], ['group' => 'sequence', 'value' => ['value' => $next]]);

            return sprintf('CMP-%d-%04d', now()->year, $next);
        });
    }
}
