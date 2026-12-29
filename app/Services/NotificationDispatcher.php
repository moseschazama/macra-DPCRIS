<?php

namespace App\Services;

use App\Enums\ParcelEventType;
use App\Models\Complaint;
use App\Models\Consent;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NotificationDispatcher
{
    public function __construct(private readonly PiiHasher $pii) {}

    public function recordConsent(Parcel $parcel, string $contactType, string $channel, bool $granted, string $source, array $evidence = []): Consent
    {
        return Consent::query()->create([
            'parcel_id' => $parcel->id,
            'contact_type' => $contactType,
            'channel' => $channel,
            'purpose' => 'parcel_notifications',
            'granted' => $granted,
            'source' => $source,
            'granted_at' => $granted ? now() : null,
            'revoked_at' => $granted ? null : now(),
            'evidence' => $evidence === [] ? null : $evidence,
            'created_at' => now(),
        ]);
    }

    public function hasConsent(Parcel $parcel, string $contactType, string $channel): bool
    {
        $latest = Consent::query()
            ->where('parcel_id', $parcel->id)
            ->where('contact_type', $contactType)
            ->where('channel', $channel)
            ->where('purpose', 'parcel_notifications')
            ->orderByDesc('id')
            ->first();

        return $latest !== null && $latest->granted && $latest->revoked_at === null;
    }

    public function revokeConsent(Parcel $parcel, string $contactType, string $channel, string $source = 'portal'): Consent
    {
        return $this->recordConsent($parcel, $contactType, $channel, false, $source);
    }

    /**
     * Queue/send parcel notifications only where the recipient explicitly consented.
     */
    public function notifyParcelEvent(Parcel $parcel, ParcelEventType $type, ?Carbon $occurredAt = null): int
    {
        $map = [
            'registered' => [[$type::Registered, ['sender', 'receiver']]],
            'dispatched' => [[$type::Dispatched, ['receiver']]],
            'in_transit' => [[$type::InTransit, ['receiver']]],
            'arrived' => [[$type::Arrived, ['receiver', 'sender']]],
            'collected' => [[$type::Collected, ['receiver', 'sender']]],
            'exception' => [[$type::Exception, ['receiver', 'sender']]],
            'returned' => [[$type::Returned, ['sender']]],
            'cancelled' => [[$type::Cancelled, ['sender']]],
        ];

        $contactTypes = [];
        foreach ($map as $entries) {
            foreach ($entries as [$eventType, $contacts]) {
                if ($eventType === $type) {
                    $contactTypes = array_merge($contactTypes, $contacts);
                }
            }
        }

        $sent = 0;

        foreach (array_unique($contactTypes) as $contactType) {
            $contact = $this->contactFor($parcel, $contactType);

            foreach (['sms', 'whatsapp', 'email'] as $channel) {
                if (! $this->hasConsent($parcel, $contactType, $channel)) {
                    continue;
                }

                $destination = match ($channel) {
                    'email' => $contact['email'],
                    default => $contact['phone'],
                };

                if ($destination === null || $destination === '') {
                    continue;
                }

                [$subject, $body] = $this->renderParcelTemplate($type->value, $parcel, $contact);

                $this->createNotification([
                    'operator_id' => $parcel->operator_id,
                    'parcel_id' => $parcel->id,
                    'customer_id' => $this->customerIdFor($destination),
                    'channel' => $channel,
                    'template' => $type->value === 'registered' ? 'parcel_registered' : 'parcel_'.$type->value,
                    'subject' => $subject,
                    'body' => $body,
                    'payload' => ['tracking_no' => $parcel->tracking_no, 'event' => $type->value, 'contact_type' => $contactType],
                ], $destination);

                $sent++;
            }
        }

        return $sent;
    }

    public function notifyOperator(Operator $operator, string $template, string $subject, string $body, array $payload = []): ?Notification
    {
        $email = $operator->contact_email;

        if ($email === null || $email === '') {
            return null;
        }

        return $this->createNotification([
            'operator_id' => $operator->id,
            'channel' => 'email',
            'template' => $template,
            'subject' => $subject,
            'body' => $body,
            'payload' => $payload,
        ], $email);
    }

    /**
     * Regulatory inbox message to MACRA officers (not marketing; no consent basis required).
     */
    public function notifyRegulator(string $template, string $subject, string $body, array $payload = []): int
    {
        $officers = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['macra_admin', 'macra_officer']))
            ->where('status', 'active')
            ->get();

        $count = 0;

        foreach ($officers as $officer) {
            $this->createNotification([
                'channel' => 'email',
                'template' => $template,
                'subject' => $subject,
                'body' => $body,
                'payload' => array_merge($payload, ['officer_id' => $officer->id]),
            ], $officer->email);
            $count++;
        }

        return $count;
    }

    public function notifyComplainant(Complaint $complaint, string $template, array $context = []): ?Notification
    {
        $email = $complaint->complainant_email ?: null;
        $phone = $complaint->complainant_phone ?: null;
        $channel = $email !== null ? 'email' : 'sms';
        $destination = $email ?? $phone;

        if ($destination === null) {
            return null;
        }

        $body = sprintf(
            'Hello %s, update on complaint %s: %s. %s',
            $complaint->complainant_name,
            $complaint->reference,
            $context['status'] ?? $complaint->statusEnum()->label(),
            $context['message'] ?? '',
        );

        return $this->createNotification([
            'operator_id' => $complaint->operator_id,
            'parcel_id' => $complaint->parcel_id,
            'complaint_id' => $complaint->id,
            'customer_id' => $complaint->complainant_customer_id,
            'channel' => $channel,
            'template' => $template,
            'subject' => 'DPCRIS complaint '.$complaint->reference,
            'body' => trim($body),
            'payload' => ['complaint_reference' => $complaint->reference],
        ], $destination);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createNotification(array $attributes, ?string $recipient): Notification
    {
        $simulated = (bool) config('dpcris.demo.simulated_delivery', true);
        $localInbox = app()->environment('local');
        $hash = $recipient !== null && $recipient !== ''
            ? hash('sha256', mb_strtolower(trim($recipient)))
            : null;

        return Notification::query()->create(array_merge([
            'public_id' => (string) Str::ulid(),
            'status' => $localInbox ? 'sent' : 'queued',
            'provider' => $localInbox ? 'local_inbox' : null,
            'provider_message_id' => $localInbox ? 'LOCAL-'.Str::upper(Str::random(10)) : null,
            'queued_at' => now(),
            'sent_at' => $localInbox ? now() : null,
        ], $attributes, [
            'recipient_enc' => $this->pii->encrypt($recipient),
            'recipient_hash' => $hash,
        ]));
    }

    /**
     * @return array{name: string, phone: string|null, email: string|null}
     */
    private function contactFor(Parcel $parcel, string $contactType): array
    {
        if ($contactType === 'sender') {
            return ['name' => $parcel->sender_name, 'phone' => $parcel->sender_phone, 'email' => $parcel->sender_email];
        }

        return ['name' => $parcel->receiver_name, 'phone' => $parcel->receiver_phone, 'email' => $parcel->receiver_email];
    }

    private function customerIdFor(?string $destination): ?int
    {
        if ($destination === null || trim($destination) === '') {
            return null;
        }

        $normalized = mb_strtolower(trim($destination));
        $hash = str_contains($normalized, '@')
            ? $this->pii->hashEmail($normalized)
            : $this->pii->hashPhone($normalized);

        return Customer::query()
            ->where(function ($query) use ($hash, $normalized) {
                $query->where('phone_hash', $hash);
                if (str_contains($normalized, '@')) {
                    $query->orWhere('email_hash', $hash);
                }
            })
            ->value('id');
    }

    /**
     * @param  array{name: string, phone: string|null, email: string|null}  $contact
     * @return array{0: string, 1: string}
     */
    private function renderParcelTemplate(string $event, Parcel $parcel, array $contact): array
    {
        $origin = $parcel->originDistrict?->name ?? 'origin';
        $destination = $parcel->destinationDistrict?->name ?? 'destination';
        $tracking = $parcel->tracking_no;
        $name = Str::of($contact['name'])->trim()->explode(' ')->first() ?: 'customer';

        $message = match ($event) {
            'registered' => "has been registered for delivery from {$origin} to {$destination}.",
            'dispatched' => "has been dispatched from {$origin} and is on its way to {$destination}.",
            'in_transit' => "is in transit to {$destination}.",
            'arrived' => "has arrived at {$destination} and is ready for collection.",
            'collected' => 'has been collected. Thank you for using our service.',
            'exception' => 'has a delivery exception. The operator will contact you. Keep this tracking number for follow-up.',
            'returned' => 'is being returned to the sender.',
            'cancelled' => 'registration has been cancelled.',
            default => 'has a status update.',
        };

        return [
            "DPCRIS: Parcel {$tracking} update",
            "Hello {$name}, your parcel {$tracking} {$message}",
        ];
    }
}
