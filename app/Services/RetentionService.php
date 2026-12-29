<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\IdempotencyKey;
use App\Models\Notification;
use App\Models\Parcel;
use App\Models\VerificationSession;
use Illuminate\Support\Facades\DB;

class RetentionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Apply retention policy: anonymise old personal data and purge expired transient records.
     *
     * @return array<string, int>
     */
    public function anonymise(): array
    {
        $retention = config('dpcris.retention');
        $now = now();
        $counts = [
            'parcels_anonymised' => 0,
            'complaints_anonymised' => 0,
            'notifications_purged' => 0,
            'verification_sessions_purged' => 0,
            'idempotency_keys_purged' => 0,
        ];

        DB::transaction(function () use ($retention, $now, &$counts): void {
            $parcelCutoff = $now->copy()->subDays((int) $retention['parcels_days']);

            $parcels = Parcel::query()
                ->where('registered_at', '<', $parcelCutoff)
                ->where('sender_name', '!=', '[redacted]')
                ->get();

            foreach ($parcels as $parcel) {
                $parcel->forceFill([
                    'sender_name' => '[redacted]',
                    'sender_phone_enc' => null,
                    'sender_phone_hash' => null,
                    'sender_email_enc' => null,
                    'sender_email_hash' => null,
                    'receiver_name' => '[redacted]',
                    'receiver_phone_enc' => null,
                    'receiver_phone_hash' => null,
                    'receiver_email_enc' => null,
                    'receiver_email_hash' => null,
                ])->save();

                $counts['parcels_anonymised']++;
            }

            $complaintCutoff = $now->copy()->subDays((int) $retention['complaints_days']);

            $complaints = Complaint::query()
                ->where('created_at', '<', $complaintCutoff)
                ->where('complainant_name', '!=', '[redacted]')
                ->get();

            foreach ($complaints as $complaint) {
                $complaint->forceFill([
                    'complainant_name' => '[redacted]',
                    'complainant_phone_enc' => null,
                    'complainant_phone_hash' => null,
                    'complainant_email_enc' => null,
                ])->save();

                $counts['complaints_anonymised']++;
            }

            $counts['notifications_purged'] = Notification::query()
                ->where('created_at', '<', $now->copy()->subDays((int) $retention['notifications_days']))
                ->delete();

            $counts['verification_sessions_purged'] = VerificationSession::query()
                ->where('created_at', '<', $now->copy()->subDays((int) $retention['verification_sessions_days']))
                ->delete();

            $counts['idempotency_keys_purged'] = IdempotencyKey::query()
                ->where('expires_at', '<', $now)
                ->delete();
        });

        $this->audit->log('privacy.anonymised', null, $counts, null, 'system', 'Retention service');

        return $counts;
    }
}
